<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** The whole offcut stock of the user. An empty list empties it. */
class OffcutStockRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'offcuts' => ['present', 'array', 'max:500'],
            'offcuts.*.profile' => ['required', 'string', 'max:50'],
            'offcuts.*.length' => ['required', 'integer', 'min:1', 'max:'.config('cutting.limits.max_stock_length')],
            'offcuts.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
