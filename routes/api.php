<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CuttingPlanController;
use App\Http\Controllers\Api\LengthComparisonController;
use App\Http\Controllers\Api\OffcutController;
use App\Http\Controllers\Api\OptimizeController;
use App\Http\Controllers\Api\PresetController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\WindowController;
use Illuminate\Support\Facades\Route;

// Public: the optimiser, the material presets and the window helper need no account.
Route::middleware('throttle:60,1')->group(function () {
    Route::post('/optimize', OptimizeController::class);
    Route::post('/compare-lengths', LengthComparisonController::class);
    Route::get('/presets', PresetController::class);
    Route::get('/windows/types', [WindowController::class, 'types']);
    Route::post('/windows/cut-list', [WindowController::class, 'cutList']);
});

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,login'); // the last word gives it a counter of its own

// Saving and reading plans requires a Sanctum token.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/plans', [CuttingPlanController::class, 'index']);
    Route::post('/plans', [CuttingPlanController::class, 'store']);
    Route::get('/plans/{plan}', [CuttingPlanController::class, 'show']);
    Route::put('/plans/{plan}', [CuttingPlanController::class, 'update']);
    Route::delete('/plans/{plan}', [CuttingPlanController::class, 'destroy']);
    Route::post('/plans/{plan}/cut', [CuttingPlanController::class, 'cut']);

    Route::get('/offcuts', [OffcutController::class, 'index']);
    Route::put('/offcuts', [OffcutController::class, 'update']);

    Route::get('/report', ReportController::class);
});
