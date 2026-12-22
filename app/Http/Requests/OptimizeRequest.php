<?php

namespace App\Http\Requests;

use App\Services\Cutting\CuttingJob;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validates a cutting job. Settings are optional and fall back to config/cutting.php.
 * Lengths are whole millimetres.
 */
class OptimizeRequest extends FormRequest
{
    public function rules(): array
    {
        $maxLength = config('cutting.limits.max_stock_length');

        return [
            'stock_length' => ['nullable', 'integer', 'min:500', "max:{$maxLength}"],
            'kerf' => ['nullable', 'integer', 'min:0', 'max:20'],
            'end_trim' => ['nullable', 'integer', 'min:0', 'max:200'],
            'min_offcut' => ['nullable', 'integer', 'min:0', "max:{$maxLength}"],

            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.profile' => ['required', 'string', 'max:50'],
            'items.*.label' => ['nullable', 'string', 'max:100'],
            'items.*.length' => ['required', 'integer', 'min:1', "max:{$maxLength}"],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],

            'offcuts' => ['nullable', 'array', 'max:200'],
            'offcuts.*.profile' => ['required', 'string', 'max:50'],
            'offcuts.*.length' => ['required', 'integer', 'min:1', "max:{$maxLength}"],
            'offcuts.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * Checks that need the whole payload. (Trim vs. stock length needs no check here: with the limits
     * above at least 100 mm always remains, and CuttingSettings guards it again in the domain.)
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $pieces = array_sum(array_column($this->input('items', []), 'quantity'));
                $maxPieces = config('cutting.limits.max_pieces');
                if ($pieces > $maxPieces) {
                    $validator->errors()->add('items', __('messages.too_many_pieces', ['max' => $maxPieces, 'pieces' => $pieces]));
                }
            },
        ];
    }

    /** The validated input as a domain object for the optimiser. */
    public function job(): CuttingJob
    {
        return CuttingJob::fromArray($this->jobInput(), config('cutting.defaults'));
    }

    /** Only the fields that describe the job (StorePlanRequest adds a name on top). */
    public function jobInput(): array
    {
        return collect($this->validated())
            ->only(['stock_length', 'kerf', 'end_trim', 'min_offcut', 'items', 'offcuts'])
            ->all();
    }
}
