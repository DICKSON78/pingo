<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSmsPurchaseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['nullable', 'numeric', 'min:1000'],
            'package_id' => ['nullable', 'integer', 'exists:sms_packages,id'],
            'customer_phone_number' => ['nullable', 'string', 'regex:/^\+?\d{9,15}$/'],
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (blank($this->input('amount')) && blank($this->input('package_id'))) {
                    $validator->errors()->add('amount', 'Enter an amount of at least 1,000 TZS or choose a package.');
                }

                if (blank($this->input('customer_phone_number'))
                    && blank($this->user()?->provider_customer_id)) {
                    $validator->errors()->add('customer_phone_number', 'Enter your M-Pesa phone number so the payment prompt can be sent to your phone.');
                }
            },
        ];
    }
}
