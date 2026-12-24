<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlanRequest;
use App\Http\Resources\CuttingPlanResource;
use App\Http\Resources\CuttingPlanSummaryResource;
use App\Models\CuttingPlan;
use App\Services\Plans\CuttingPlanService;
use App\Services\Plans\OffcutStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CuttingPlanController extends Controller
{
    public function __construct(private readonly CuttingPlanService $plans) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $plans = $request->user()->cuttingPlans()
            ->select(['id', 'name', 'new_bars_used', 'waste_percent', 'cut_at', 'created_at'])
            ->latest()->latest('id')
            ->paginate(20);

        return CuttingPlanSummaryResource::collection($plans);
    }

    public function store(StorePlanRequest $request): JsonResponse
    {
        $plan = $this->plans->create($request->user(), $request->validated('name'), $request->jobInput());

        return (new CuttingPlanResource($plan))->response()->setStatusCode(201);
    }

    public function show(CuttingPlan $plan): CuttingPlanResource
    {
        Gate::authorize('view', $plan);

        return new CuttingPlanResource($plan);
    }

    public function update(StorePlanRequest $request, CuttingPlan $plan): CuttingPlanResource
    {
        Gate::authorize('update', $plan);

        return new CuttingPlanResource($this->plans->update($plan, $request->validated('name'), $request->jobInput()));
    }

    /** The plan was cut on the saw: its offcuts are booked into the user's stock. */
    public function cut(CuttingPlan $plan, OffcutStock $stock): CuttingPlanSummaryResource
    {
        Gate::authorize('update', $plan);
        $stock->markAsCut($plan);

        return new CuttingPlanSummaryResource($plan);
    }

    public function destroy(CuttingPlan $plan): Response
    {
        Gate::authorize('delete', $plan);
        $plan->delete();

        return response()->noContent();
    }
}
