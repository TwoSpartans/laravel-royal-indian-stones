<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSampleCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'finish' => ['required', 'string', 'max:120'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sample_size_grade_id' => ['nullable', 'integer', 'exists:sample_size_grades,id'],
            'weight_kg' => ['nullable', 'numeric', 'min:0.1', 'max:200'],
        ];
    }
}
