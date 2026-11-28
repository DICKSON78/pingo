<?php

namespace App\Http\Requests;

use App\Actions\AllowedSenderNames;
use App\Models\Contact;
use App\Models\ContactList;
use App\Models\Message;
use App\Models\Template;
use App\Models\WhatsappTemplate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMessageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Message::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:1600'],
            'channel' => ['required', 'string', Rule::in(['sms', 'whatsapp'])],
            'sender_name' => ['nullable', 'string', 'max:255', Rule::in(app(AllowedSenderNames::class)->names($this->user()))],
            'whatsapp_template_id' => ['nullable', 'integer', 'exists:whatsapp_templates,id'],
            'template_params' => ['nullable', 'string', 'max:1000'],
            'contacts' => ['sometimes', 'array'],
            'contacts.*' => ['integer', 'exists:contacts,id'],
            'contact_lists' => ['sometimes', 'array'],
            'contact_lists.*' => ['integer', 'exists:contact_lists,id'],
            'phone_numbers' => ['sometimes', 'array'],
            'phone_numbers.*' => ['string', 'regex:/^\+?\d{9,15}$/'],
            'template_id' => ['nullable', 'integer', 'exists:templates,id'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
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

                $contacts = $this->array('contacts');
                $contactLists = $this->array('contact_lists');
                $phoneNumbers = array_filter($this->array('phone_numbers'));

                if ($contacts === [] && $contactLists === [] && $phoneNumbers === []) {
                    $validator->errors()->add('recipients', 'Select at least one contact, list, or phone number.');
                }

                $this->validateOwnership($contacts, 'contacts', Contact::class, $validator);
                $this->validateOwnership($contactLists, 'contact_lists', ContactList::class, $validator);

                $templateId = $this->input('template_id');

                if ($templateId !== null && ! Template::whereKey($templateId)->where('user_id', $this->user()->id)->exists()) {
                    $validator->errors()->add('template_id', 'The selected template is invalid.');
                }

                if ($this->input('channel') === 'whatsapp') {
                    $whatsappTemplateId = $this->input('whatsapp_template_id');

                    if ($whatsappTemplateId === null) {
                        $validator->errors()->add('whatsapp_template_id', 'Choose an approved WhatsApp template.');
                    } elseif (! WhatsappTemplate::whereKey($whatsappTemplateId)->where('is_active', true)->exists()) {
                        $validator->errors()->add('whatsapp_template_id', 'The selected WhatsApp template is invalid.');
                    }
                }
            },
        ];
    }

    /**
     * @param  array<int, mixed>  $ids
     * @param  class-string<Contact|ContactList>  $modelClass
     */
    private function validateOwnership(array $ids, string $field, string $modelClass, Validator $validator): void
    {
        if ($ids === []) {
            return;
        }

        $ownedCount = $modelClass::whereKey($ids)
            ->where('user_id', $this->user()->id)
            ->count();

        if ($ownedCount !== count($ids)) {
            $validator->errors()->add($field, 'One or more selected items do not belong to you.');
        }
    }
}
