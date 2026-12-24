<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/** Same job as POST /optimize, plus a name to save it under and, optionally, the preset it started from and the price of a bar. */
class StorePlanRequest extends OptimizeRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'name' => ['required', 'string', 'max:120'],
            'material' => ['nullable', 'string', Rule::in(array_keys(config('cutting.presets')))],
            'bar_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ];
    }

    /** The optimiser ignores the material and the price; they are kept so that the UI can show them again when the plan is opened. */
    public function jobInput(): array
    {
        return parent::jobInput() + array_filter(['material' => $this->validated('material'), 'bar_price' => $this->validated('bar_price')]);
    }
}
