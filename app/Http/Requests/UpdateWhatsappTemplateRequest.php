<?php

namespace App\Http\Requests;

use App\Models\WhatsappTemplate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWhatsappTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin ?? false;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        /** @var WhatsappTemplate $template */
        $template = $this->route('whatsapp_template');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('whatsapp_templates', 'name')->ignore($template->id)],
            'template_id' => ['required', 'string', 'max:255', Rule::unique('whatsapp_templates', 'template_id')->ignore($template->id)],
            'preview' => ['nullable', 'string', 'max:1000'],
            'params_count' => ['integer', 'min:0', 'max:20'],
            'is_active' => ['boolean'],
        ];
    }
}
