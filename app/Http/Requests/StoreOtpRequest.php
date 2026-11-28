<?php

namespace App\Http\Requests;

use App\Actions\AllowedSenderNames;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'phone_number' => ['required', 'string', 'regex:/^\+?\d{9,15}$/'],
            'channel' => ['required', 'string', Rule::in(['sms', 'whatsapp'])],
            'brand_name' => ['nullable', 'string', 'max:255'],
            'sender_name' => ['nullable', 'string', 'max:255', Rule::in(app(AllowedSenderNames::class)->names($this->user()))],
            'email_address' => ['nullable', 'email'],
        ];
    }
}
