<?php

namespace App\Http\Requests;

use App\Rules\AllowedPhoneNumber;
use App\Support\PhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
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
     * Saves the wallet number in one form (255712345678), however it was typed.
     */
    protected function prepareForValidation(): void
    {
        $phoneNumber = $this->input('customer_phone_number');

        if (is_string($phoneNumber) && ($normalized = PhoneNumber::normalizeAllowed($phoneNumber, ['255'])) !== null) {
            $this->merge(['customer_phone_number' => $normalized]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['nullable', 'numeric', 'min:1000', 'max:100000000'],
            'package_id' => ['nullable', 'integer', Rule::exists('sms_packages', 'id')->where('is_active', true)],
            // The prompt is charged in TZS, so it goes to a Tanzanian mobile money wallet on any network.
            'customer_phone_number' => ['nullable', 'string', new AllowedPhoneNumber(['255'])],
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

                if (blank($this->input('customer_phone_number'))) {
                    $validator->errors()->add('customer_phone_number', 'Enter your mobile money number (M-Pesa, Mixx by Yas, Airtel Money, HaloPesa or another network) so the payment prompt can be sent to your phone.');
                }
            },
        ];
    }
}
