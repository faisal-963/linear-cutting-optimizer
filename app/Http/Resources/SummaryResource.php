<?php

namespace App\Http\Resources;

use App\Services\Cutting\OptimizationResult;
use App\Services\Cutting\ProfileResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Totals block, shared by the whole result and by each profile
 * (both use the SummarisesBars trait, so they expose the same methods).
 *
 * @mixin OptimizationResult|ProfileResult
 */
class SummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'new_bars_used' => $this->newBarsUsed(),
            'offcuts_used' => $this->offcutsUsed(),
            'pieces' => $this->piecesCount(),
            'stock_length_used_mm' => $this->stockLengthUsed(),
            'pieces_length_mm' => $this->piecesLength(),
            'kerf_mm' => $this->kerfLength(),
            'trim_mm' => $this->trimLength(),
            'scrap_mm' => $this->scrapLength(),
            'waste_mm' => $this->wasteLength(),
            'waste_percent' => $this->wastePercent(),
            'reusable_offcuts' => $this->reusableOffcuts(),
        ];
    }
}
