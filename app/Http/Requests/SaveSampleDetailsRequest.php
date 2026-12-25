<?php

namespace App\Http\Requests;

use App\Support\SampleDetails;
use Illuminate\Foundation\Http\FormRequest;

class SaveSampleDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Leaving the form keeps what was typed, so an unfinished form is not checked yet.
     */
    public function isLeaving(): bool
    {
        return $this->input('go') === 'samples';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if ($this->isLeaving()) {
            return array_fill_keys(SampleDetails::FIELDS, ['nullable', 'string', 'max:2000']);
        }

        return [...SampleDetails::rules($this->all()), 'website' => ['prohibited']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return SampleDetails::messages();
    }
}
