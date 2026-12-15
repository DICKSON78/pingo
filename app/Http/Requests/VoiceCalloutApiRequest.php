<?php

namespace App\Http\Requests;

use App\Rules\AllowedPhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VoiceCalloutApiRequest extends FormRequest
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
            'language' => ['sometimes', 'string', Rule::in(['sw', 'en'])],
            'message' => ['required', 'string', 'max:500'],
            'recipients' => ['required', 'array', 'min:1', 'max:10000'],
            'recipients.*.to' => ['required', 'string', AllowedPhoneNumber::forVoice()],
            'recipients.*.vars' => ['nullable', 'array'],
            'recipients.*.vars.*' => ['string', 'max:100'],
        ];
    }
}
