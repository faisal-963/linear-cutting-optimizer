<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OffcutStockRequest;
use App\Services\Plans\OffcutStock;
use App\Support\PieceNames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OffcutController extends Controller
{
    public function __construct(private readonly OffcutStock $stock) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => PieceNames::translate($this->stock->of($request->user()))]);
    }

    public function update(OffcutStockRequest $request): JsonResponse
    {
        $this->stock->replace($request->user(), $request->validated('offcuts'));

        return $this->index($request);
    }
}
