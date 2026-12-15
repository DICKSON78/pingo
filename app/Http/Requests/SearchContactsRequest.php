<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SearchContactsRequest extends FormRequest
{
    /**
     * The largest page the pickers may ask for.
     */
    public const MAX_LIMIT = 100;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'list_id' => ['nullable', 'integer'],
            'member_of' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function limit(): int
    {
        return min(self::MAX_LIMIT, max(1, $this->integer('limit', 50)));
    }
}
