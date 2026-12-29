<?php

namespace Tests\Unit\Cutting;

use App\Services\Cutting\Bar;
use App\Services\Cutting\CutItem;
use App\Services\Cutting\CuttingJob;
use App\Services\Cutting\CuttingOptimizer;
use App\Services\Cutting\CuttingSettings;
use App\Services\Cutting\Exceptions\CuttingException;
use App\Services\Cutting\Exceptions\PieceTooLongException;
use App\Services\Cutting\OptimizationResult;
use App\Services\Cutting\Piece;
use App\Services\Cutting\StockOffcut;
use App\Services\Cutting\Strategies\FullBarFirst;
use App\Services\Cutting\Strategies\PackingStrategy;
use PHPUnit\Framework\TestCase;

/** The optimiser is plain PHP, so these tests need no Laravel application. */
class CuttingOptimizerTest extends TestCase
{
    public function test_pieces_that_exactly_fill_a_bar_leave_no_waste(): void
    {
        $result = $this->optimize([new CutItem('Frame', 'Frame', 2000, 3)], kerf: 0, trim: 0);

        $this->assertSame(1, $result->newBarsUsed());
        $this->assertSame(0, $result->wasteLength());
        $this->assertSame(Bar::REMAINDER_NONE, $result->bars()[0]->remainderType());
    }

    public function test_the_last_piece_needs_no_kerf_when_it_ends_exactly_at_the_bar_end(): void
    {
        // 2998 + 4 (one cut) + 2998 = 6000
        $result = $this->optimize([new CutItem('Frame', 'Frame', 2998, 2)], kerf: 4, trim: 0);

        $bar = $result->bars()[0];
        $this->assertSame(1, $result->newBarsUsed());
        $this->assertSame([4, 0], array_map(fn ($cut) => $cut->kerfAfter, $bar->cuts()));
        $this->assertSame(0, $bar->remaining());
    }

    public function test_kerf_is_charged_after_every_cut_and_shifts_piece_positions(): void
    {
        $result = $this->optimize([new CutItem('Frame', 'Frame', 1000, 3)], kerf: 4, trim: 0, minOffcut: 500);

        $bar = $result->bars()[0];
        $this->assertSame([0, 1004, 2008], array_map(fn ($cut) => $cut->position, $bar->cuts()));
        $this->assertSame(12, $bar->kerfUsed());
        $this->assertSame(6000 - 3000 - 12, $bar->remaining());
        $this->assertSame(Bar::REMAINDER_REUSABLE, $bar->remainderType());
        $this->assertSame(12, $result->wasteLength(), 'A reusable offcut is not waste; only the kerf is.');
    }

    public function test_kerf_can_push_a_piece_onto_a_new_bar(): void
    {
        // 3000 + 4 leaves 2996, which is too short for the second 3000 mm piece.
        $result = $this->optimize([new CutItem('Frame', 'Frame', 3000, 2)], kerf: 4, trim: 0);

        $this->assertSame(2, $result->newBarsUsed());
    }

    public function test_end_trim_is_removed_from_both_ends_of_a_new_bar(): void
    {
        $result = $this->optimize([new CutItem('Frame', 'Frame', 5980, 1)], kerf: 4, trim: 10);

        $bar = $result->bars()[0];
        $this->assertSame(10, $bar->cuts()[0]->position, 'First piece starts after the trim.');
        $this->assertSame(20, $bar->trimUsed());
        $this->assertSame(0, $bar->remaining());
        $this->assertSame(20, $result->wasteLength());
    }

    public function test_a_piece_longer_than_the_usable_length_is_rejected_with_a_clear_error(): void
    {
        try {
            $this->optimize([new CutItem('Frame', 'Frame top W7', 5981, 1)], trim: 10);
            $this->fail('Expected PieceTooLongException.');
        } catch (PieceTooLongException $e) {
            $this->assertSame(5980, $e->usableLength);
            $this->assertStringContainsString('Frame top W7', $e->getMessage());
            $this->assertStringContainsString('5980 mm', $e->getMessage());
        }
    }

    public function test_offcuts_in_stock_are_used_before_new_bars(): void
    {
        $result = $this->optimize(
            [new CutItem('Frame', 'Frame', 1200, 1)],
            offcuts: [new StockOffcut('Frame', 1500)],
        );

        $this->assertSame(0, $result->newBarsUsed());
        $this->assertSame(1, $result->offcutsUsed());

        $bar = $result->bars()[0];
        $this->assertSame(Bar::SOURCE_OFFCUT, $bar->source);
        $this->assertSame(0, $bar->trimUsed(), 'Offcuts are stored with clean ends, so no trim.');
        $this->assertSame(1500 - 1200 - 4, $bar->remaining());
        $this->assertSame(Bar::REMAINDER_SCRAP, $bar->remainderType());
    }

    public function test_offcuts_of_another_profile_or_that_are_not_needed_are_left_in_stock(): void
    {
        $result = $this->optimize(
            [new CutItem('Frame', 'Frame', 1200, 1)],
            offcuts: [new StockOffcut('Sash', 1500), new StockOffcut('Frame', 800, quantity: 3)],
        );

        $this->assertSame(1, $result->newBarsUsed());
        $this->assertSame(0, $result->offcutsUsed());
        $this->assertCount(1, $result->bars());
    }

    public function test_full_bar_first_wins_when_only_the_right_combination_fits(): void
    {
        // Piece by piece gives [3000, 2400] [1800 x 3] [1200]. As combinations: [3000, 1800, 1200] [2400, 1800, 1800].
        $profile = $this->optimize([
            new CutItem('Frame', 'A', 3000, 1),
            new CutItem('Frame', 'B', 2400, 1),
            new CutItem('Frame', 'C', 1800, 3),
            new CutItem('Frame', 'D', 1200, 1),
        ], kerf: 0, trim: 0)->profiles[0];

        $this->assertSame('full_bar_first', $profile->algorithm);
        $this->assertSame([3, 3, 2], array_column($profile->comparison, 'new_bars'));
        $this->assertSame(0, $profile->wasteLength());
        $this->assertSame(2, $profile->fewestBars, 'The plan is proven to be the best possible.');
    }

    public function test_full_bar_first_uses_offcuts_and_never_cuts_a_piece_twice(): void
    {
        $bars = (new FullBarFirst)->pack(
            array_map(fn (int $length) => new Piece('Frame', $length), [1200, 700, 700, 500, 500]),
            [1200, 400],
            new CuttingSettings(6000, 0, 0, 500),
        );

        // The 1200 fills the longer offcut, nothing fits on the 400, and the rest shares one new bar.
        $this->assertSame([[1200], [700, 700, 500, 500]], array_map(
            fn (Bar $bar) => array_map(fn ($cut) => $cut->length, $bar->cuts()),
            $bars,
        ));
    }

    public function test_best_fit_wins_when_it_needs_fewer_bars(): void
    {
        // First Fit: [4200,1200] [2700,2100,900] [900] = 3 bars; Best Fit: [4200,900,900] [2700,2100,1200] = 2 bars.
        // First Fit's waste is only the 300 mm scrap on bar 2: the 600 and 5100 mm leftovers are reusable offcuts.
        $result = $this->optimize($this->lengths([4200, 2700, 2100, 1200, 900, 900]), kerf: 0, trim: 0);

        $profile = $result->profile('Frame');
        $this->assertSame('best_fit_decreasing', $profile->algorithm);
        $this->assertSame(2, $profile->newBarsUsed());
        $this->assertSame([
            ['algorithm' => 'first_fit_decreasing', 'new_bars' => 3, 'waste_mm' => 300],
            ['algorithm' => 'best_fit_decreasing', 'new_bars' => 2, 'waste_mm' => 0],
            ['algorithm' => 'full_bar_first', 'new_bars' => 2, 'waste_mm' => 0],
        ], $profile->comparison);
    }

    public function test_first_fit_wins_when_it_needs_fewer_bars(): void
    {
        // First Fit fills [4200,1200,600] and [2400,2100,900,600] exactly; Best Fit's tighter early choice strands a 600 mm piece.
        $result = $this->optimize($this->lengths([4200, 2400, 2100, 1200, 900, 600, 600]), kerf: 0, trim: 0);

        $profile = $result->profile('Frame');
        $this->assertSame('first_fit_decreasing', $profile->algorithm);
        $this->assertSame(2, $profile->newBarsUsed());
        $this->assertSame(3, $profile->comparison[1]['new_bars']);
    }

    public function test_on_a_tie_the_first_strategy_is_kept(): void
    {
        $result = $this->optimize([new CutItem('Frame', 'Frame', 1000, 2)]);

        $this->assertSame('first_fit_decreasing', $result->profile('Frame')->algorithm);
    }

    public function test_with_equal_bar_counts_the_plan_with_less_waste_wins(): void
    {
        // Both layouts use 2 bars of 1000 mm. Layout "tight" leaves 100 mm scrap + a 700 mm reusable offcut;
        // layout "loose" leaves 200 mm scrap + 600 mm reusable. Less scrap wins even though it is listed second.
        $optimizer = new CuttingOptimizer([
            $this->scriptedStrategy('loose', [[500, 300], [400]]),
            $this->scriptedStrategy('tight', [[500, 400], [300]]),
        ]);

        $job = new CuttingJob(new CuttingSettings(1000, 0, 0, 300), $this->lengths([500, 400, 300]));
        $profile = $optimizer->optimize($job)->profile('Frame');

        $this->assertSame('tight', $profile->algorithm);
        $this->assertSame(100, $profile->wasteLength());
    }

    public function test_each_profile_is_optimised_on_its_own_bars(): void
    {
        $result = $this->optimize([
            new CutItem('Frame', 'Frame top', 1500, 2),
            new CutItem('Sash', 'Sash side', 1100, 2),
            new CutItem('frame', 'Frame side', 1200, 2), // same profile, different case
        ]);

        $this->assertSame(['Frame', 'Sash'], array_map(fn ($p) => $p->profile, $result->profiles));
        $this->assertSame(1, $result->profile('Frame')->newBarsUsed());
        $this->assertSame(1, $result->profile('Sash')->newBarsUsed());
        $this->assertSame(2, $result->newBarsUsed());

        $sashLabels = array_map(fn ($cut) => $cut->label, $result->profile('Sash')->bars()[0]->cuts());
        $this->assertSame(['Sash side', 'Sash side'], $sashLabels);
    }

    public function test_every_bar_balances_and_every_piece_is_placed(): void
    {
        $items = [
            new CutItem('Frame', 'A', 1730, 7),
            new CutItem('Frame', 'B', 1210, 9),
            new CutItem('Frame', 'C', 645, 11),
            new CutItem('Frame', 'D', 2390, 3),
        ];

        $result = $this->optimize($items, offcuts: [new StockOffcut('Frame', 2500, 2)]);

        $this->assertSame(7 + 9 + 11 + 3, $result->piecesCount());
        foreach ($result->bars() as $bar) {
            $this->assertSame($bar->length, $bar->piecesLength() + $bar->kerfUsed() + $bar->trimUsed() + $bar->remaining());
        }

        $expectedWaste = $result->stockLengthUsed() - $result->piecesLength() - array_sum($result->reusableOffcuts());
        $this->assertSame($expectedWaste, $result->wasteLength());
        $this->assertSame(round($expectedWaste / $result->stockLengthUsed() * 100, 2), $result->wastePercent());
    }

    public function test_an_empty_cut_list_is_rejected(): void
    {
        $this->expectException(CuttingException::class);

        $this->optimize([]);
    }

    public function test_settings_with_no_usable_length_are_rejected(): void
    {
        $this->expectException(CuttingException::class);

        new CuttingSettings(stockLength: 1000, endTrim: 500);
    }

    // --- helpers -------------------------------------------------------------------------------

    /**
     * @param  list<CutItem>  $items
     * @param  list<StockOffcut>  $offcuts
     */
    private function optimize(array $items, int $kerf = 4, int $trim = 10, int $minOffcut = 500, array $offcuts = []): OptimizationResult
    {
        $job = new CuttingJob(new CuttingSettings(6000, $kerf, $trim, $minOffcut), $items, $offcuts);

        return (new CuttingOptimizer)->optimize($job);
    }

    /** @return list<CutItem> one Frame item per length */
    private function lengths(array $lengths): array
    {
        return array_map(fn (int $length) => new CutItem('Frame', "{$length} mm", $length), $lengths);
    }

    /** A fake strategy that returns a fixed layout, to test the selection rule in isolation. */
    private function scriptedStrategy(string $name, array $layout): PackingStrategy
    {
        return new class($name, $layout) implements PackingStrategy
        {
            public function __construct(private string $name, private array $layout) {}

            public function name(): string
            {
                return $this->name;
            }

            public function pack(array $pieces, array $offcutLengths, CuttingSettings $settings): array
            {
                return array_map(function (array $lengths) use ($settings) {
                    $bar = Bar::newBar($settings);
                    foreach ($lengths as $length) {
                        $bar->add(new Piece("{$length} mm", $length));
                    }

                    return $bar;
                }, $this->layout);
            }
        };
    }
}
