<?php

namespace Database\Factories;

use App\Models\CuttingPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Lightweight plan for tests that only need a row to exist.
 * Seeded demo plans are produced by the real optimiser (see DatabaseSeeder).
 *
 * @extends Factory<CuttingPlan>
 */
class CuttingPlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Job '.$this->faker->unique()->numberBetween(100, 999),
            'input' => ['items' => [['profile' => 'Frame', 'label' => 'Frame', 'length' => 1200, 'quantity' => 2]]],
            'result' => ['summary' => ['new_bars_used' => 1, 'waste_percent' => 60.0]],
            'new_bars_used' => 1,
            'waste_percent' => 60.0,
        ];
    }
}
