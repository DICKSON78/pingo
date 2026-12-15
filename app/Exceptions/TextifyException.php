<?php

namespace App\Exceptions;

use RuntimeException;

class TextifyException extends RuntimeException
{
    /**
     * @param  int|null  $status  The HTTP status, or null when the provider could not be reached.
     * @param  string|null  $errorCode  The provider's machine-readable error, such as validation_error.
     */
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?string $errorCode = null,
        public readonly bool $connectionFailed = false,
    ) {
        parent::__construct($message);
    }

    /**
     * Whether trying again later may succeed: the provider was unreachable, busy, or failed on its side.
     */
    public function isRetryable(): bool
    {
        return $this->connectionFailed || $this->status === 429 || ($this->status !== null && $this->status >= 500);
    }
}
