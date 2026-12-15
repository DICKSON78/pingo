<?php

namespace App\Rules;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class AllowedPhoneNumber implements ValidationRule
{
    /**
     * @param  array<int, string>|null  $countryCodes  Defaults to the configured SMS destinations.
     */
    public function __construct(private readonly ?array $countryCodes = null) {}

    /**
     * A rule for numbers the provider can place voice calls to.
     */
    public static function forVoice(): self
    {
        return new self(config('billing.voice_country_codes'));
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || PhoneNumber::normalize($value) === null) {
            $fail('The :attribute must be a valid phone number, such as 0712345678 or +255712345678.');

            return;
        }

        if (! PhoneNumber::isAllowed($value, $this->countryCodes)) {
            $codes = implode(', ', array_map(fn (string $code): string => "+{$code}", $this->countryCodes ?? config('billing.allowed_country_codes')));
            $fail("The :attribute must be a full number in a supported country ({$codes}).");
        }
    }
}
