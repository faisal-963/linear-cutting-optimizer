<?php

namespace App\Http\Resources;

use App\Services\Cutting\ProfileResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProfileResult */
class ProfileResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'profile' => $this->profile,
            'algorithm' => $this->algorithm,
            'comparison' => $this->comparison,
            'fewest_bars' => $this->fewestBars,
            'summary' => new SummaryResource($this->resource),
            'bars' => BarResource::collection($this->bars()),
        ];
    }
}
