<?php

namespace App\Support;

use App\Models\SampleCountry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The contact and address details of a sample order, kept in the session until the order is placed.
 */
class SampleDetails
{
    private const SESSION_KEY = 'sample_details';

    public const FIELDS = [
        'customer_name', 'company_name', 'email', 'phone_country_code', 'phone', 'country',
        'shipping_address_line_1', 'shipping_address_line_2', 'city', 'state', 'postal_code',
        'billing_same_as_shipping', 'billing_name', 'billing_address_line_1', 'billing_address_line_2',
        'billing_city', 'billing_state', 'billing_postal_code', 'billing_country', 'instructions',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function saved(Request $request): array
    {
        $details = $request->session()->get(self::SESSION_KEY, []);

        return is_array($details) ? $details : [];
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function save(Request $request, array $details): void
    {
        $request->session()->put(self::SESSION_KEY, array_intersect_key($details, array_flip(self::FIELDS)));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function rules(array $input): array
    {
        $country = strtoupper((string) ($input['country'] ?? ''));
        $billingCountry = strtoupper((string) ($input['billing_country'] ?? ''));
        $separateBilling = ! filter_var($input['billing_same_as_shipping'] ?? true, FILTER_VALIDATE_BOOL);
        $billing = fn (bool $required = true): Closure|string => $separateBilling && $required ? 'required' : 'nullable';

        return [
            'customer_name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'phone_country_code' => ['required', 'string', 'regex:/^\+?\d{1,4}$/'],
            'phone' => ['required', 'string', 'regex:/^[\d\s().-]{5,20}$/'],
            'country' => ['required', 'string', Rule::exists(SampleCountry::class, 'iso2')->where('is_supported', true)],
            'shipping_address_line_1' => ['required', 'string', 'max:180'],
            'shipping_address_line_2' => ['nullable', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:100'],
            'state' => [in_array($country, SampleDefaults::STATE_REQUIRED, true) ? 'required' : 'nullable', 'string', 'max:100'],
            'postal_code' => [in_array($country, SampleDefaults::NO_POSTAL_CODE, true) ? 'nullable' : 'required', 'string', 'max:20'],
            'billing_same_as_shipping' => ['required', 'boolean'],
            'billing_name' => [$billing(), 'string', 'max:150'],
            'billing_address_line_1' => [$billing(), 'string', 'max:180'],
            'billing_address_line_2' => ['nullable', 'string', 'max:180'],
            'billing_city' => [$billing(), 'string', 'max:100'],
            'billing_state' => ['nullable', 'string', 'max:100'],
            'billing_postal_code' => [$billing(! in_array($billingCountry, SampleDefaults::NO_POSTAL_CODE, true)), 'string', 'max:20'],
            'billing_country' => $separateBilling
                ? ['required', 'string', Rule::exists(SampleCountry::class, 'iso2')]
                : ['nullable', 'string', 'size:2'],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'customer_name.required' => 'Enter your full name.',
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter an email address like name@example.com.',
            'phone_country_code' => 'Enter the country code, such as +44.',
            'phone.required' => 'Enter a phone number for the courier.',
            'phone.regex' => 'Enter the phone number using digits only.',
            'country.required' => 'Choose the country to deliver to.',
            'country.exists' => 'We do not ship samples to that country yet. Choose another country.',
            'shipping_address_line_1.required' => 'Enter the street address.',
            'city.required' => 'Enter the town or city.',
            'state.required' => 'Enter the state or province.',
            'postal_code.required' => 'Enter the postal code.',
            'billing_name.required' => 'Enter the name for the bill.',
            'billing_address_line_1.required' => 'Enter the billing street address.',
            'billing_city.required' => 'Enter the billing town or city.',
            'billing_postal_code.required' => 'Enter the billing postal code.',
            'billing_country' => 'Choose the billing country.',
            '*.max' => 'This is too long. Use :max characters or fewer.',
        ];
    }
}
