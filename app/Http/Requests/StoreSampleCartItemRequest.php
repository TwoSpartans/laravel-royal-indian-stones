<?php

namespace App\Http\Requests;

use App\Services\SampleCartService;
use Illuminate\Foundation\Http\FormRequest;

class StoreSampleCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A single sample may be sent without the "items" list.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('items')) {
            $this->merge(['items' => [$this->only(['finish', 'quantity', 'sample_size_id', 'sample_size_grade_id', 'weight_kg'])]]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:60'],
            'items.*' => ['array'],
            'items.*.finish' => ['required', 'string', 'max:120'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:'.SampleCartService::MAX_QUANTITY],
            'items.*.sample_size_id' => ['nullable', 'integer'],
            'items.*.sample_size_grade_id' => ['nullable', 'integer'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0.1', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id' => 'Choose a stone first.',
            'items' => 'Choose at least one finish first.',
            'items.*.finish' => 'Choose a finish.',
            'items.*.quantity' => 'Choose between 1 and '.SampleCartService::MAX_QUANTITY.' samples of each finish.',
            'items.*.weight_kg' => 'Choose a valid sample weight.',
        ];
    }
}
