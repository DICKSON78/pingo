<?php

namespace App\Http\Requests;

use App\Actions\AllowedSenderNames;
use App\Rules\AllowedPhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendMessageApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'channel' => ['required', 'string', Rule::in(['sms', 'whatsapp'])],
            'body' => ['required_if:channel,sms', 'string', 'max:1600'],
            'sender_name' => ['nullable', 'string', 'max:255', Rule::in(app(AllowedSenderNames::class)->names($this->user()))],
            'recipients' => ['required', 'array', 'min:1', 'max:1000'],
            'recipients.*' => ['string', new AllowedPhoneNumber],
            'whatsapp_template_id' => ['required_if:channel,whatsapp', 'nullable', 'integer', 'exists:whatsapp_templates,id'],
            'template_params' => ['nullable', 'array'],
            'template_params.*' => ['string', 'max:100'],
        ];
    }
}
