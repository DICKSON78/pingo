<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasMessageAudience;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EstimateMessageRequest extends FormRequest
{
    use HasMessageAudience;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Typed numbers are not validated one by one here: numbers that cannot be sent to are counted as skipped.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:1600'],
            'channel' => ['nullable', 'string', Rule::in(['sms', 'whatsapp'])],
            'all_contacts' => ['sometimes', 'boolean'],
            'contacts' => ['sometimes', 'array'],
            'contacts.*' => ['integer'],
            'excluded_contacts' => ['sometimes', 'array'],
            'excluded_contacts.*' => ['integer'],
            'contact_lists' => ['sometimes', 'array'],
            'contact_lists.*' => ['integer'],
            'phone_numbers' => ['sometimes', 'array', 'max:10000'],
            'phone_numbers.*' => ['nullable', 'string', 'max:30'],
        ];
    }
}
