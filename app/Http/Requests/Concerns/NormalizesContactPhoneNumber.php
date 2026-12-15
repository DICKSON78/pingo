<?php

namespace App\Http\Requests\Concerns;

use App\Support\PhoneNumber;

/**
 * Saves every contact number in one form (+255712345678), so 0712345678 and
 * +255712345678 are recognised as the same contact.
 */
trait NormalizesContactPhoneNumber
{
    protected function prepareForValidation(): void
    {
        $phoneNumber = $this->input('phone_number');

        if (is_string($phoneNumber) && ($normalized = PhoneNumber::forContact($phoneNumber)) !== null) {
            $this->merge(['phone_number' => $normalized]);
        }
    }
}
