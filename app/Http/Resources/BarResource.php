<?php

namespace App\Http\Resources;

use App\Services\Cutting\Bar;
use App\Services\Cutting\Cut;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Bar */
class BarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'source' => $this->source,
            'stock_length' => $this->length,
            'trim_per_end' => $this->trimPerEnd,
            'cuts' => array_map(fn (Cut $cut) => [
                'label' => $cut->label,
                'length' => $cut->length,
                'position' => $cut->position,
                'kerf_after' => $cut->kerfAfter,
            ], $this->cuts()),
            'pieces_length' => $this->piecesLength(),
            'kerf_mm' => $this->kerfUsed(),
            'trim_mm' => $this->trimUsed(),
            'remaining_mm' => $this->remaining(),
            'remainder' => $this->remainderType(),
            'waste_mm' => $this->wasteLength(),
        ];
    }
}
