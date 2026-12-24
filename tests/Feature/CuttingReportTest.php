<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Plans\CuttingPlanService;
use App\Services\Plans\OffcutStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** The report over the plans that were cut. */
class CuttingReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-05-15 10:00');
        Sanctum::actingAs($this->user = User::factory()->create());
    }

    public function test_it_adds_up_the_plans_by_month_and_by_profile(): void
    {
        $this->cut('2026-04-02', 'Frame', 5000);
        $this->cut('2026-05-03', 'إطار', 5000); // the same profile, saved in Arabic
        $this->cut('2026-05-04', 'Sash', 5900);

        $report = $this->report();

        $this->assertSame(['2025-12', '2026-01', '2026-02', '2026-03', '2026-04', '2026-05'], array_column($report['months'], 'month'));
        $this->assertSame([0, 0, 0, 0, 1, 2], array_column($report['months'], 'new_bars'));
        // Each 5000 leaves 976 mm, which is kept: 20 mm trim and 4 mm kerf are lost. The 5900 leaves 76 mm of scrap on top.
        $this->assertSame([['Sash', 100], ['Frame', 48]], array_map(fn ($row) => [$row['profile'], $row['waste_mm']], $report['profiles']));
        $this->assertSame(3, $report['total']['plans']);
        $this->assertSame(148, $report['total']['waste_mm']);
        $this->assertSame(0.8, $report['total']['waste_percent']); // 148 of 18,000 mm
    }

    public function test_it_says_how_many_bars_the_offcuts_saved(): void
    {
        $this->cut('2026-05-03', 'Frame', 1500, offcut: 1600);

        $total = $this->report()['total'];

        $this->assertSame([0, 1, 0.3], [$total['new_bars'], $total['offcuts_used'], $total['bars_saved']]); // 1500 of a 6000 bar
    }

    public function test_only_plans_that_were_cut_in_the_last_six_months_count(): void
    {
        $this->cut('2025-11-30', 'Frame', 5000);
        app(CuttingPlanService::class)->create($this->user, 'Only an idea', $this->job('Frame', 5000));
        $this->cut('2026-05-03', 'Frame', 5000, by: User::factory()->create());

        $this->assertSame(0, $this->report()['total']['plans']);
        $this->assertSame([], $this->report()['profiles']);
    }

    public function test_it_needs_an_account(): void
    {
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/report')->assertUnauthorized();
    }

    private function report(): array
    {
        return $this->getJson('/api/report', ['Accept-Language' => 'en'])->assertOk()->json('data');
    }

    private function cut(string $day, string $profile, int $length, ?int $offcut = null, ?User $by = null): void
    {
        $this->travelTo($day);
        $plan = app(CuttingPlanService::class)->create($by ?? $this->user, 'Job', $this->job($profile, $length, $offcut));
        app(OffcutStock::class)->markAsCut($plan);
        $this->travelTo('2026-05-15 10:00');
    }

    private function job(string $profile, int $length, ?int $offcut = null): array
    {
        return [
            'stock_length' => 6000, 'kerf' => 4, 'end_trim' => 10, 'min_offcut' => 500,
            'items' => [['profile' => $profile, 'length' => $length, 'quantity' => 1]],
            'offcuts' => $offcut ? [['profile' => $profile, 'length' => $offcut, 'quantity' => 1]] : [],
        ];
    }
}
