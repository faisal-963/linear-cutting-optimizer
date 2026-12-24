<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** The offcuts a user keeps, and how cutting a plan changes them. */
class OffcutStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_the_stock_is_saved_as_a_whole_and_equal_offcuts_share_a_line(): void
    {
        $this->saveStock([['Frame', 900, 1], ['Sash', 700, 2]])->assertOk();
        $this->saveStock([['Frame', 1200, 1], ['frame', 1200, 2], ['Frame', 800, 1]])->assertOk();

        $this->assertStock([['Frame', 1200, 3], ['Frame', 800, 1]]);

        $this->saveStock([])->assertOk();
        $this->assertStock([]);
    }

    public function test_cutting_a_plan_takes_out_what_it_used_and_brings_in_what_is_left(): void
    {
        $this->saveStock([['Frame', 1500, 2]]);
        $plan = $this->savePlan(); // one piece from the offcut, one from a new bar

        $this->postJson("/api/plans/{$plan}/cut")->assertOk()->assertJsonPath('data.id', $plan);

        // 6000 - 2 x 10 trim - 4000 - 4 kerf = 1976 comes back; one of the two 1500 is gone (its 96 mm rest is scrap).
        $this->assertStock([['Frame', 1976, 1], ['Frame', 1500, 1]]);
    }

    public function test_a_plan_can_be_cut_only_once_and_stays_as_it_was(): void
    {
        $plan = $this->savePlan();
        $this->postJson("/api/plans/{$plan}/cut")->assertOk();
        $stock = $this->getJson('/api/offcuts')->json('data');

        $this->postJson("/api/plans/{$plan}/cut")->assertUnprocessable();
        $this->putJson("/api/plans/{$plan}", $this->job())->assertUnprocessable();

        $this->assertSame($stock, $this->getJson('/api/offcuts')->json('data'));
    }

    public function test_a_profile_is_the_same_one_in_both_languages(): void
    {
        $this->saveStock([['إطار', 1500, 1]]);

        $this->assertStock([['Frame', 1500, 1]]);
        $this->assertSame('إطار', $this->getJson('/api/offcuts', ['Accept-Language' => 'ar'])->json('data.0.profile'));
    }

    public function test_everybody_has_a_stock_of_their_own(): void
    {
        $this->saveStock([['Frame', 1500, 1]]);
        $plan = $this->savePlan();

        Sanctum::actingAs(User::factory()->create());

        $this->assertStock([]);
        $this->postJson("/api/plans/{$plan}/cut")->assertForbidden();
    }

    public function test_the_stock_needs_an_account_and_valid_lengths(): void
    {
        $this->saveStock([['Frame', 0, 1]])->assertJsonValidationErrors('offcuts.0.length');

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/offcuts')->assertUnauthorized();
    }

    public function test_the_price_of_a_bar_is_saved_with_the_plan(): void
    {
        $plan = $this->savePlan(['bar_price' => 14.5]);

        $this->getJson("/api/plans/{$plan}")->assertJsonPath('data.input.bar_price', 14.5);
    }

    private function job(array $extra = []): array
    {
        return $extra + [
            'name' => 'Trial',
            'stock_length' => 6000, 'kerf' => 4, 'end_trim' => 10, 'min_offcut' => 500,
            'items' => [
                ['profile' => 'Frame', 'label' => 'Long', 'length' => 4000, 'quantity' => 1],
                ['profile' => 'Frame', 'label' => 'Short', 'length' => 1400, 'quantity' => 1],
            ],
            'offcuts' => [['profile' => 'Frame', 'length' => 1500, 'quantity' => 1]],
        ];
    }

    private function savePlan(array $extra = []): int
    {
        return $this->postJson('/api/plans', $this->job($extra))->assertCreated()->json('data.id');
    }

    /** @param  list<array{string, int, int}>  $rows  [profile, length, quantity] */
    private function saveStock(array $rows)
    {
        return $this->putJson('/api/offcuts', ['offcuts' => array_map(fn ($row) => array_combine(['profile', 'length', 'quantity'], $row), $rows)]);
    }

    private function assertStock(array $rows): void
    {
        $this->assertSame($rows, array_map('array_values', $this->getJson('/api/offcuts', ['Accept-Language' => 'en'])->assertOk()->json('data')));
    }
}
