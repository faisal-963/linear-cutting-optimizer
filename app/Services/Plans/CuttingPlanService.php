<?php

namespace App\Services\Plans;

use App\Http\Resources\OptimizationResultResource;
use App\Models\CuttingPlan;
use App\Models\User;
use App\Services\Cutting\CuttingJob;
use App\Services\Cutting\CuttingOptimizer;

/**
 * Runs the optimiser and stores the plan for a user.
 * The result is always computed on the server; a client cannot submit its own "result".
 */
class CuttingPlanService
{
    public function __construct(private readonly CuttingOptimizer $optimizer) {}

    /** @param  array  $input  validated job input (settings, items, offcuts) */
    public function create(User $user, string $name, array $input): CuttingPlan
    {
        return $user->cuttingPlans()->create($this->calculate($name, $input));
    }

    /** @param  array  $input  the whole job again, not only what changed */
    public function update(CuttingPlan $plan, string $name, array $input): CuttingPlan
    {
        $plan->assertNotCut();
        $plan->update($this->calculate($name, $input));

        return $plan;
    }

    private function calculate(string $name, array $input): array
    {
        $result = $this->optimizer->optimize(CuttingJob::fromArray($input, config('cutting.defaults')));

        return [
            'name' => $name,
            'input' => $input,
            // Stored in exactly the shape POST /api/optimize returns, so the frontend can render both the same way.
            'result' => (new OptimizationResultResource($result))->resolve(),
            'new_bars_used' => $result->newBarsUsed(),
            'waste_percent' => $result->wastePercent(),
        ];
    }
}
