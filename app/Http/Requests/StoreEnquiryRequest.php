<?php

namespace App\Http\Requests;

use App\Models\EnquiryAttachment;
use App\Support\FormResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreEnquiryRequest extends FormRequest
{
    private const SINGLE_LINE_FIELDS = [
        'company_name' => 'company',
        'phone' => 'phone',
        'product' => 'product',
        'quantity' => 'quantity',
        'dimensions' => 'dimensions',
        'finish' => 'finish',
        'destination' => 'destination',
        'project' => 'project',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];
        foreach (['name', 'email', 'message', 'target_date', 'website', ...array_keys(self::SINGLE_LINE_FIELDS)] as $key) {
            $value = $this->input($key);
            if (is_string($value)) {
                $trimmed[$key] = trim($value);
            }
        }
        $this->merge($trimmed);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'max:254'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/(?:\d\D*){6}/'],
            'message' => ['required', 'string', 'min:10', 'max:8000'],
            'product' => ['nullable', 'string', 'max:180'],
            'project' => ['nullable', 'string', 'max:180'],
            'quantity' => ['nullable', 'string', 'max:100'],
            'dimensions' => ['nullable', 'string', 'max:120'],
            'finish' => ['nullable', 'string', 'max:120'],
            'destination' => ['nullable', 'string', 'max:100'],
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
            'name.required' => 'Please check the name field.',
            'name.max' => 'Please check the name field.',
            'email.required' => 'Please check the email field.',
            'email.max' => 'Please check the email field.',
            'company_name.max' => 'Please check the company field.',
            'phone.max' => 'Please check the phone field.',
            'phone.regex' => 'Please enter a full phone or WhatsApp number with the country code.',
            'message.required' => 'Please check the message field.',
            'message.min' => 'Please describe your requirements in at least 10 characters.',
            'message.max' => 'Please check the message field.',
            'product.max' => 'Please check the product field.',
            'quantity.max' => 'Please check the quantity field.',
            'dimensions.max' => 'Please check the dimensions field.',
            'finish.max' => 'Please check the finish field.',
            'destination.max' => 'Please check the destination field.',
            'target_date.date_format' => 'Please choose a valid date.',
            'target_date.after_or_equal' => 'Please choose a date from today onwards.',
            ...EnquiryAttachment::messages(),
            'website.prohibited' => 'Please leave the website field empty.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $name = $this->input('name');
            $email = $this->input('email');
            if (is_string($name) && preg_match('/[\r\n\0]/', $name)) {
                $validator->errors()->add('name', 'Please use a single line for the name field.');
            }
            if (is_string($email) && $email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $validator->errors()->add('email', 'Please enter a valid email address.');
            }
            foreach (self::SINGLE_LINE_FIELDS as $key => $label) {
                $value = $this->input($key);
                if (is_string($value) && preg_match('/[\r\n\0]/', $value)) {
                    $validator->errors()->add($key, 'Please use a single line for the '.$label.' field.');
                }
            }
        });
    }

    /**
     * The subject of the office email, made from what the buyer asks about.
     */
    public function subjectLine(): string
    {
        $project = (string) $this->validated('project');
        $product = (string) $this->validated('product');

        return match (true) {
            $product !== '' => 'Quotation: '.$product,
            $project !== '' => 'Project enquiry: '.$project,
            default => 'Natural stone quotation',
        };
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(FormResponse::make(false, (string) $validator->errors()->first(), 422));
    }
}
