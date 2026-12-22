<?php

namespace App\Http\Resources;

use App\Models\CuttingPlan;
use Illuminate\Http\Request;

/** @mixin CuttingPlan */
class CuttingPlanResource extends CuttingPlanSummaryResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'input' => $this->input,
            'result' => $this->result,
        ];
    }
}
