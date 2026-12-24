<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Plans\CuttingReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __invoke(Request $request, CuttingReport $report): JsonResponse
    {
        return response()->json(['data' => $report->of($request->user())]);
    }
}
