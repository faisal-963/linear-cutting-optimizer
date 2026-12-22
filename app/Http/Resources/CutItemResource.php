<?php

namespace App\Http\Resources;

use App\Services\Cutting\CutItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CutItem */
class CutItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'profile' => $this->profile,
            'label' => $this->label,
            'length' => $this->length,
            'quantity' => $this->quantity,
        ];
    }
}
