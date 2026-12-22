<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OptimizeRequest;
use App\Http\Resources\OptimizationResultResource;
use App\Services\Cutting\CuttingOptimizer;

/** Public endpoint: run the optimiser without saving anything. */
class OptimizeController extends Controller
{
    public function __construct(private readonly CuttingOptimizer $optimizer) {}

    public function __invoke(OptimizeRequest $request): OptimizationResultResource
    {
        return new OptimizationResultResource($this->optimizer->optimize($request->job()));
    }
}
