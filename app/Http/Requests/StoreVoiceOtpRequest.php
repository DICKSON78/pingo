<?php

namespace App\Http\Requests;

use App\Rules\AllowedPhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVoiceOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'to' => ['required', 'string', AllowedPhoneNumber::forVoice()],
            'code' => ['required', 'string', 'regex:/^\d{4,10}$/'],
            'lang' => ['required', 'string', Rule::in(['sw', 'en'])],
        ];
    }
}
