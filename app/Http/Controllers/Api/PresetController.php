<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\PieceNames;
use Illuminate\Http\JsonResponse;

/** Materials with typical settings and a sample job, from config/cutting.php. */
class PresetController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $presets = collect(config('cutting.presets'))
            ->map(fn (array $preset, string $key) => [
                'key' => $key,
                ...$preset,
                'items' => PieceNames::translate($preset['items']),
                'offcuts' => PieceNames::translate($preset['offcuts']),
            ])
            ->values();

        return response()->json(['data' => $presets]);
    }
}
