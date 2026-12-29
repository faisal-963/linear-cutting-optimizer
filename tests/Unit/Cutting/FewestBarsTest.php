<?php

namespace Tests\Unit\Cutting;

use App\Services\Cutting\CutItem;
use App\Services\Cutting\CuttingJob;
use App\Services\Cutting\CuttingOptimizer;
use App\Services\Cutting\CuttingSettings;
use App\Services\Cutting\FewestBars;
use App\Services\Cutting\Piece;
use App\Services\Cutting\StockOffcut;
use PHPUnit\Framework\TestCase;

class FewestBarsTest extends TestCase
{
    public function test_the_total_length_decides_for_short_pieces(): void
    {
        // 7 x 1000 = 7000 mm does not fit into one bar of 6000.
        $this->assertSame(2, $this->fewestBars(array_fill(0, 7, 1000)));
        $this->assertSame(1, $this->fewestBars(array_fill(0, 6, 1000)));
    }

    public function test_the_kerf_counts_except_after_the_last_piece(): void
    {
        // 2998 + 4 + 2998 = 6000: one cut is enough. One millimetre more and it is not.
        $this->assertSame(1, $this->fewestBars([2998, 2998], kerf: 4));
        $this->assertSame(2, $this->fewestBars([2999, 2998], kerf: 4));
    }

    public function test_pieces_longer_than_half_a_bar_never_share_one(): void
    {
        // Together 9300 mm, so the length alone would allow two bars.
        $this->assertSame(3, $this->fewestBars([3100, 3100, 3100]));
    }

    public function test_a_bar_holds_only_so_many_pieces_of_one_length(): void
    {
        // 10 x 1700 = 17000 mm would fit into three bars of 6000 by length, but only three fit on each bar.
        $this->assertSame(4, $this->fewestBars(array_fill(0, 10, 1700)));
    }

    public function test_offcuts_in_stock_take_their_share(): void
    {
        $this->assertSame(1, $this->fewestBars(array_fill(0, 7, 1000), offcuts: [1000]));
        $this->assertSame(2, $this->fewestBars([3100, 3100, 3100], offcuts: [3500]));
        $this->assertSame(0, $this->fewestBars([1000], offcuts: [5000]));
    }

    public function test_no_plan_ever_needs_fewer_bars_than_this(): void
    {
        mt_srand(963); // the same random jobs every time

        for ($job = 0; $job < 200; $job++) {
            $items = array_map(fn () => new CutItem('Frame', 'A', mt_rand(200, 5900), mt_rand(1, 4)), range(1, mt_rand(1, 8)));
            $offcuts = mt_rand(0, 1) ? [new StockOffcut('Frame', mt_rand(500, 3000), 1)] : [];
            $profile = (new CuttingOptimizer)->optimize(new CuttingJob(new CuttingSettings(6000, 4, 10, 500), $items, $offcuts))->profiles[0];

            foreach ($profile->comparison as $plan) {
                $this->assertGreaterThanOrEqual($profile->fewestBars, $plan['new_bars'], "Job {$job}");
            }
        }
    }

    /**
     * @param  list<int>  $lengths
     * @param  list<int>  $offcuts
     */
    private function fewestBars(array $lengths, int $kerf = 0, array $offcuts = []): int
    {
        $pieces = array_map(fn (int $length) => new Piece('Frame', $length), $lengths);

        return FewestBars::for($pieces, $offcuts, new CuttingSettings(6000, $kerf, 0, 500));
    }
}
