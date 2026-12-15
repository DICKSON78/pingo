<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGroupFromSelectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Contact ids are not checked one by one: the group is filled from the user's own contacts only.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('contact_lists', 'name')->where(fn ($query) => $query->where('user_id', $this->user()->id)),
            ],
            'all_contacts' => ['sometimes', 'boolean'],
            'contacts' => ['required_unless:all_contacts,true', 'array', 'max:10000'],
            'contacts.*' => ['integer'],
            'excluded_contacts' => ['sometimes', 'array'],
            'excluded_contacts.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contacts.required_unless' => 'Select the contacts to put in the group first.',
            'name.unique' => 'You already have a group with this name.',
        ];
    }
}
