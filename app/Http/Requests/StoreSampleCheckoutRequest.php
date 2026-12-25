<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSampleCheckoutRequest extends FormRequest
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
        $billingRequired = ! $this->boolean('billing_same_as_shipping', true);

        return [
            'checkout_token' => ['required', 'string', 'max:64'],
            'customer_name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone_country_code' => ['required', 'string', 'max:8'],
            'phone' => ['required', 'string', 'max:40'],
            'country' => ['required', 'string', 'size:2'],
            'shipping_address_line_1' => ['required', 'string', 'max:180'],
            'shipping_address_line_2' => ['nullable', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:20'],
            'billing_same_as_shipping' => ['sometimes', 'boolean'],
            'billing_name' => [Rule::requiredIf($billingRequired), 'nullable', 'string', 'max:150'],
            'billing_address_line_1' => [Rule::requiredIf($billingRequired), 'nullable', 'string', 'max:180'],
            'billing_address_line_2' => ['nullable', 'string', 'max:180'],
            'billing_city' => [Rule::requiredIf($billingRequired), 'nullable', 'string', 'max:100'],
            'billing_state' => ['nullable', 'string', 'max:100'],
            'billing_postal_code' => [Rule::requiredIf($billingRequired), 'nullable', 'string', 'max:20'],
            'billing_country' => [Rule::requiredIf($billingRequired), 'nullable', 'string', 'size:2'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'website' => ['prohibited'],
        ];
    }
}
