<?php

namespace App\Http\Requests;

/** Same job as POST /optimize, plus a name to save it under. */
class StorePlanRequest extends OptimizeRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'name' => ['required', 'string', 'max:120'],
        ];
    }
}
