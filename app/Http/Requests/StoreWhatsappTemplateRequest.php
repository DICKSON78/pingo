<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWhatsappTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin ?? false;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('whatsapp_templates', 'name')],
            'template_id' => ['required', 'string', 'max:255', Rule::unique('whatsapp_templates', 'template_id')],
            'preview' => ['nullable', 'string', 'max:1000'],
            'params_count' => ['integer', 'min:0', 'max:20'],
            'is_active' => ['boolean'],
        ];
    }
}
