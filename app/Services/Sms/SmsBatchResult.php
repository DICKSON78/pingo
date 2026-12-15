<?php

namespace App\Services\Sms;

/**
 * The provider's answer to a batch: accepted, refused, or worth trying again later.
 */
final readonly class SmsBatchResult
{
    public const ACCEPTED = 'accepted';

    public const REJECTED = 'rejected';

    public const RETRYABLE = 'retryable';

    /**
     * @param  array<int, string|null>  $providerMessageIds  Keyed by recipient id, when the provider returns ids.
     */
    private function __construct(
        public string $outcome,
        public array $providerMessageIds = [],
        public ?string $error = null,
        public ?string $errorCode = null,
    ) {}

    /**
     * @param  array<int, string|null>  $providerMessageIds
     */
    public static function accepted(array $providerMessageIds = []): self
    {
        return new self(self::ACCEPTED, $providerMessageIds);
    }

    public static function rejected(string $error, ?string $errorCode = null): self
    {
        return new self(self::REJECTED, error: $error, errorCode: $errorCode);
    }

    public static function retryable(string $error, ?string $errorCode = null): self
    {
        return new self(self::RETRYABLE, error: $error, errorCode: $errorCode);
    }

    public function isAccepted(): bool
    {
        return $this->outcome === self::ACCEPTED;
    }

    public function isRetryable(): bool
    {
        return $this->outcome === self::RETRYABLE;
    }

    /**
     * Whether the provider refused the request because of one or more bad recipients,
     * so sending the recipients one by one can find the bad ones.
     */
    public function isRecipientValidationError(): bool
    {
        return $this->outcome === self::REJECTED && $this->errorCode === 'validation_error';
    }
}
