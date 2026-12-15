<?php

namespace App\Http\Requests;

use App\Models\Contact;
use App\Models\ContactList;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateContactListRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('contact_list')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var ContactList $contactList */
        $contactList = $this->route('contact_list');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('contact_lists', 'name')
                    ->where(fn ($query) => $query->where('user_id', $this->user()->id))
                    ->ignore($contactList->id),
            ],
            'contacts' => ['sometimes', 'array'],
            'contacts.*' => [
                'integer',
                Rule::exists('contacts', 'id')->where(fn ($query) => $query->where('user_id', $this->user()->id)),
            ],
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
                if ($validator->errors()->hasAny(['name', 'contacts', 'contacts.*'])) {
                    return;
                }

                $contactIds = $this->array('contacts');

                if ($contactIds === []) {
                    return;
                }

                $ownedCount = Contact::whereKey($contactIds)
                    ->where('user_id', $this->user()->id)
                    ->count();

                if ($ownedCount !== count($contactIds)) {
                    $validator->errors()->add('contacts', 'One or more selected contacts do not belong to you.');
                }
            },
        ];
    }
}
