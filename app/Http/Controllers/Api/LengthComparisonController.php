<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OptimizeRequest;
use App\Services\Cutting\LengthComparison;
use Illuminate\Http\JsonResponse;

/** Public endpoint: which bar length is the best one for this job? */
class LengthComparisonController extends Controller
{
    public function __invoke(OptimizeRequest $request, LengthComparison $comparison): JsonResponse
    {
        return response()->json(['data' => $comparison->compare($request->job(), config('cutting.lengths_on_offer'))]);
    }
}
