<?php

namespace App\Http\Requests;

use App\Rules\AllowedPhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVoiceCalloutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'language' => ['required', 'string', Rule::in(['sw', 'en'])],
            'message' => ['required', 'string', 'max:500'],
            'contacts' => ['sometimes', 'array'],
            'contacts.*' => ['integer', 'exists:contacts,id'],
            'phone_numbers' => ['sometimes', 'array'],
            'phone_numbers.*' => ['string', AllowedPhoneNumber::forVoice()],
        ];
    }
}
