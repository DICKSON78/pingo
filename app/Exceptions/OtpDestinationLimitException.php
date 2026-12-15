<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Too many passcodes have gone to the same number recently.
 */
class OtpDestinationLimitException extends RuntimeException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        $minutes = max(1, (int) ceil($retryAfterSeconds / 60));

        parent::__construct("Too many passcodes were sent to this number. Try again in {$minutes} minute(s).");
    }
}
