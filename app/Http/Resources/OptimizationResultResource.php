<?php

namespace App\Http\Resources;

use App\Services\Cutting\OptimizationResult;
use App\Services\Cutting\ProfileResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OptimizationResult */
class OptimizationResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'settings' => $this->settings->toArray(),
            'summary' => new SummaryResource($this->resource),
            // profile => winning algorithm, for a quick overview
            'algorithms' => collect($this->profiles)
                ->mapWithKeys(fn (ProfileResult $profile) => [$profile->profile => $profile->algorithm])
                ->all(),
            'profiles' => ProfileResultResource::collection($this->profiles),
        ];
    }
}
