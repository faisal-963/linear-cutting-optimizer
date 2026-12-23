<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/** Same job as POST /optimize, plus a name to save it under and, optionally, the preset it started from. */
class StorePlanRequest extends OptimizeRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'name' => ['required', 'string', 'max:120'],
            'material' => ['nullable', 'string', Rule::in(array_keys(config('cutting.presets')))],
        ];
    }

    /** The optimiser ignores the material; it is kept so that the UI can select it again when the plan is opened. */
    public function jobInput(): array
    {
        return parent::jobInput() + array_filter(['material' => $this->validated('material')]);
    }
}
