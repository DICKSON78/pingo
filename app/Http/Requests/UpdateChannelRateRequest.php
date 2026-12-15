<?php

namespace App\Http\Requests;

use App\BillableChannel;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateChannelRateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_admin ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'credits_per_unit' => ['required', 'integer', 'min:0', 'max:1000'],
            'unit_seconds' => [
                $this->route('channel') === BillableChannel::VoiceCall ? 'required' : 'nullable',
                'integer',
                'min:1',
                'max:600',
            ],
        ];
    }
}
