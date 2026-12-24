<?php

namespace App\Http\Resources;

use App\Models\CuttingPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Light version of a saved plan for lists: no input or result JSON.
 *
 * @mixin CuttingPlan
 */
class CuttingPlanSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'new_bars_used' => $this->new_bars_used,
            'waste_percent' => (float) $this->waste_percent,
            'cut_at' => $this->cut_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
