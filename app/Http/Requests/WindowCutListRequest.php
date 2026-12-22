<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WindowCutListRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(array_keys(config('cutting.window_types')))],
            'width' => ['required', 'integer', 'min:300', 'max:6000'],
            'height' => ['required', 'integer', 'min:300', 'max:6000'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'reference' => ['nullable', 'string', 'max:30'],
        ];
    }
}
