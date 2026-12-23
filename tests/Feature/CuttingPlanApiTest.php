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
            ->assertJsonStructure(['token', 'token_type', 'expires_at']);
    }

    public function test_a_token_expires_after_the_configured_lifetime(): void
    {
        config(['sanctum.expiration' => 60]);
        User::factory()->create(['email' => 'demo@example.com', 'password' => 'password']);
        $this->freezeSecond();

        $login = $this->postJson('/api/login', ['email' => 'demo@example.com', 'password' => 'password'])
            ->assertJsonPath('expires_at', now()->addHour()->toIso8601String());
        $this->withToken($login->json('token'));

        $this->travel(59)->minutes();
        $this->getJson('/api/plans')->assertOk();

        $this->travel(2)->minutes();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/plans')->assertUnauthorized();
    }

    public function test_tokens_expire_by_default(): void
    {
        $this->assertGreaterThan(0, (int) config('sanctum.expiration'));
    }

    public function test_login_fails_with_wrong_credentials(): void
    {
        User::factory()->create(['email' => 'demo@example.com']);

        $this->postJson('/api/login', ['email' => 'demo@example.com', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_calculating_does_not_use_up_the_sign_in_attempts(): void
    {
        for ($i = 0; $i < 11; $i++) {
            $this->getJson('/api/presets')->assertOk();
        }

        $attempt = fn () => $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'wrong']);

        for ($i = 0; $i < 10; $i++) {
            $attempt()->assertUnprocessable();
        }
        $attempt()->assertTooManyRequests();
    }

    public function test_plan_endpoints_require_authentication(): void
    {
        $this->getJson('/api/plans')->assertUnauthorized();
        $this->postJson('/api/plans', [])->assertUnauthorized();

        $plan = CuttingPlan::factory()->create();
        $this->putJson("/api/plans/{$plan->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/plans/{$plan->id}")->assertUnauthorized();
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

    public function test_the_material_is_kept_with_the_plan_and_must_be_a_known_one(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $job = ['name' => 'Job 42', 'items' => [['profile' => 'Stud', 'length' => 2000, 'quantity' => 1]]];

        $this->postJson('/api/plans', $job + ['material' => 'timber'])->assertCreated()->assertJsonPath('data.input.material', 'timber');
        $this->postJson('/api/plans', $job)->assertCreated()->assertJsonMissingPath('data.input.material');
        $this->postJson('/api/plans', $job + ['material' => 'cheese'])->assertUnprocessable()->assertJsonValidationErrors('material');
    }

    public function test_changing_a_plan_calculates_it_again(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $plan = CuttingPlan::factory()->for($user)->create();

        $this->putJson("/api/plans/{$plan->id}", [
            'name' => 'Job 42, more pieces',
            'items' => [['profile' => 'Frame', 'length' => 2000, 'quantity' => 4]],
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $plan->id)
            ->assertJsonPath('data.name', 'Job 42, more pieces')
            ->assertJsonPath('data.new_bars_used', 2)
            ->assertJsonPath('data.result.summary.new_bars_used', 2);

        $this->assertSame(2, CuttingPlan::sole()->new_bars_used);
        $this->putJson("/api/plans/{$plan->id}", ['name' => 'No pieces'])->assertUnprocessable()->assertJsonValidationErrors('items');
    }

    public function test_a_user_can_delete_their_plan(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $plan = CuttingPlan::factory()->for($user)->create();

        $this->deleteJson("/api/plans/{$plan->id}")->assertNoContent();

        $this->assertModelMissing($plan);
    }

    public function test_someone_elses_plan_cannot_be_changed_or_deleted(): void
    {
        $plan = CuttingPlan::factory()->create(['name' => 'Theirs']);
        Sanctum::actingAs(User::factory()->create());

        $this->putJson("/api/plans/{$plan->id}", ['name' => 'Mine', 'items' => [['profile' => 'Frame', 'length' => 2000, 'quantity' => 1]]])->assertForbidden();
        $this->deleteJson("/api/plans/{$plan->id}")->assertForbidden();

        $this->assertSame('Theirs', $plan->fresh()->name);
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
