<?php

namespace App\Services\Sms;

/**
 * Counts billed SMS parts exactly the way the provider bills them.
 *
 * Plain text (ASCII) is 160 characters for one part, then 153 per part. Text with any
 * other character (accents, emoji, non-Latin scripts) switches the whole message to
 * Unicode: 70 characters for one part, then 63 per part. Unicode length is counted in
 * UTF-16 code units, so an emoji counts as 2. The Compose page runs the same rules in
 * resources/js/lib/smsSegments.js; keep the two in step.
 */
final class SmsSegmentCalculator
{
    public const TEXT = 'text';

    public const UNICODE = 'unicode';

    public function calculate(string $body): SmsSegments
    {
        $isUnicode = preg_match('/[^\x00-\x7F]/', $body) === 1;

        $length = $isUnicode
            ? intdiv(strlen((string) mb_convert_encoding($body, 'UTF-16LE', 'UTF-8')), 2)
            : strlen($body);

        [$singleLimit, $partLimit] = $isUnicode ? [70, 63] : [160, 153];

        $segments = match (true) {
            $length === 0 => 0,
            $length <= $singleLimit => 1,
            default => (int) ceil($length / $partLimit),
        };

        return new SmsSegments(
            encoding: $isUnicode ? self::UNICODE : self::TEXT,
            length: $length,
            segments: $segments,
            charactersPerSegment: $segments > 1 ? $partLimit : $singleLimit,
        );
    }
}
