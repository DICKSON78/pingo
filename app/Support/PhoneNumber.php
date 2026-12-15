<?php

namespace App\Support;

final class PhoneNumber
{
    /**
     * The country code completed onto local numbers that start with 0, matching the provider.
     */
    public const DEFAULT_COUNTRY_CODE = '255';

    /**
     * Normalise a phone number to international digits without "+", such as 255712345678.
     *
     * Returns null when the value cannot be a phone number.
     */
    public static function normalize(string $phoneNumber): ?string
    {
        $digits = preg_replace('/[\s\-().]/', '', trim($phoneNumber)) ?? '';
        $digits = ltrim($digits, '+');

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (! preg_match('/^\d{9,15}$/', $digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = self::DEFAULT_COUNTRY_CODE.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Whether a number normalises to one of the given country codes with a full-length subscriber number.
     *
     * @param  array<int, string>|null  $countryCodes  Defaults to the configured SMS destinations.
     */
    /**
     * The form contacts are saved in: "+" and the full international number, such as +255712345678.
     * Local numbers (0712345678, 0612 345 678) get the Tanzanian code. Null when it cannot be sent to.
     */
    public static function forContact(string $phoneNumber): ?string
    {
        $normalized = self::normalizeAllowed($phoneNumber);

        return $normalized === null ? null : '+'.$normalized;
    }

    public static function isAllowed(string $phoneNumber, ?array $countryCodes = null): bool
    {
        return self::normalizeAllowed($phoneNumber, $countryCodes) !== null;
    }

    /**
     * Normalise a number and return it only when it may be sent to.
     *
     * East African numbers have a 3-digit country code and a 9-digit subscriber number.
     *
     * @param  array<int, string>|null  $countryCodes
     */
    public static function normalizeAllowed(string $phoneNumber, ?array $countryCodes = null): ?string
    {
        $normalized = self::normalize($phoneNumber);

        if ($normalized === null || strlen($normalized) !== 12) {
            return null;
        }

        foreach ($countryCodes ?? config('billing.allowed_country_codes') as $countryCode) {
            if (str_starts_with($normalized, (string) $countryCode)) {
                return $normalized;
            }
        }

        return null;
    }
}
