<?php

namespace App\Http\Requests;

use App\Models\EnquiryAttachment;
use Illuminate\Foundation\Http\FormRequest;

class StoreBulkEnquiryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone_country_code' => ['nullable', 'string', 'max:8'],
            'phone' => ['nullable', 'string', 'max:40'],
            'product' => ['nullable', 'string', 'max:180'],
            'product_slug' => ['nullable', 'string', 'max:180'],
            'product_form' => ['nullable', 'string', 'max:120'],
            'dimensions' => ['nullable', 'string', 'max:120'],
            'thickness' => ['nullable', 'string', 'max:80'],
            'finish' => ['nullable', 'string', 'max:120'],
            'size_grade' => ['nullable', 'string', 'max:80'],
            'quantity' => ['nullable', 'string', 'max:100'],
            'quantity_unit' => ['nullable', 'string', 'max:40'],
            'destination' => ['nullable', 'string', 'max:100'],
            'destination_port' => ['nullable', 'string', 'max:120'],
            'project_requirements' => ['nullable', 'string', 'max:4000'],
            'message' => ['nullable', 'string', 'max:8000'],
            'target_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:yesterday'],
            ...EnquiryAttachment::rules(),
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'email.required' => 'Please enter a business email.',
            'email.email' => 'Please enter a valid email address.',
            'target_date.date_format' => 'Please choose a valid date.',
            'target_date.after_or_equal' => 'Please choose a date from today onwards.',
            ...EnquiryAttachment::messages(),
            'website.prohibited' => 'Please leave the website field empty.',
        ];
    }
}
