<?php

namespace App\Http\Requests;

use App\ApiTokenScope;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApiTokenRequest extends FormRequest
{
    /**
     * Token lifetimes a customer can choose, in days. An empty value means the token never expires.
     */
    public const EXPIRY_OPTIONS_IN_DAYS = [30, 90, 180, 365];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['required', 'string', 'distinct', Rule::enum(ApiTokenScope::class)],
            'expires_in_days' => ['nullable', 'integer', Rule::in(self::EXPIRY_OPTIONS_IN_DAYS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scopes.required' => 'Choose at least one permission for this token.',
            'scopes.min' => 'Choose at least one permission for this token.',
        ];
    }
}
