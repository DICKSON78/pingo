<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesContactPhoneNumber;
use App\Models\Contact;
use App\Rules\AllowedPhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContactRequest extends FormRequest
{
    use NormalizesContactPhoneNumber;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('contact')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Contact $contact */
        $contact = $this->route('contact');

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => [
                'required',
                'string',
                new AllowedPhoneNumber,
                Rule::unique('contacts', 'phone_number')
                    ->where(fn ($query) => $query->where('user_id', $this->user()->id))
                    ->ignore($contact->id),
            ],
        ];
    }
}
