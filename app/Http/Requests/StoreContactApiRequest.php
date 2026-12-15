<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesContactPhoneNumber;
use App\Rules\AllowedPhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactApiRequest extends FormRequest
{
    use NormalizesContactPhoneNumber;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => [
                'required',
                'string',
                new AllowedPhoneNumber,
                Rule::unique('contacts', 'phone_number')->where(fn ($query) => $query->where('user_id', $this->user()->id)),
            ],
        ];
    }
}
