<?php

namespace Tests\Feature;

use App\Models\CuttingPlan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CuttingPlanApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeded_demo_user_can_log_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->postJson('/api/login', ['email' => 'demo@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type']);
    }

    public function test_login_fails_with_wrong_credentials(): void
    {
        User::factory()->create(['email' => 'demo@example.com']);

        $this->postJson('/api/login', ['email' => 'demo@example.com', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_plan_endpoints_require_authentication(): void
    {
        $this->getJson('/api/plans')->assertUnauthorized();
        $this->postJson('/api/plans', [])->assertUnauthorized();
    }

    public function test_a_user_can_save_a_plan_and_the_result_is_computed_on_the_server(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/plans', [
            'name' => 'Job 42',
            'kerf' => 4,
            'items' => [['profile' => 'Frame', 'label' => 'Frame top', 'length' => 2000, 'quantity' => 4]],
            'result' => ['summary' => ['new_bars_used' => 0]], // ignored: not a validated field
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Job 42')
            ->assertJsonPath('data.new_bars_used', 2)
            ->assertJsonPath('data.result.summary.new_bars_used', 2)
            ->assertJsonPath('data.input.items.0.label', 'Frame top');

        $plan = CuttingPlan::sole();
        $this->assertSame($user->id, $plan->user_id);
        $this->assertSame('first_fit_decreasing', $plan->result['profiles'][0]['algorithm']);
        $this->assertArrayNotHasKey('name', $plan->input);
    }

    public function test_saving_a_plan_validates_the_name_and_the_job(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/plans', ['items' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'items']);
    }

    public function test_a_user_only_lists_their_own_plans(): void
    {
        $user = User::factory()->create();
        CuttingPlan::factory()->count(2)->for($user)->create();
        CuttingPlan::factory()->create(); // someone else's

        Sanctum::actingAs($user);

        $this->getJson('/api/plans')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissingPath('data.0.result');
    }

    public function test_a_user_can_view_their_plan_but_not_someone_elses(): void
    {
        $user = User::factory()->create();
        $own = CuttingPlan::factory()->for($user)->create();
        $other = CuttingPlan::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson("/api/plans/{$own->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $own->id)
            ->assertJsonStructure(['data' => ['input', 'result']]);

        $this->getJson("/api/plans/{$other->id}")->assertForbidden();
        $this->getJson('/api/plans/999999')->assertNotFound();
    }
}
