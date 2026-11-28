<?php

namespace App\Services\Sms;

final readonly class SmsDeliveryResult
{
    public function __construct(
        public bool $successful,
        public ?string $gatewayMessageId = null,
        public ?string $error = null,
    ) {}

    /**
     * Create a successful delivery result.
     */
    public static function success(string $gatewayMessageId): self
    {
        return new self(successful: true, gatewayMessageId: $gatewayMessageId);
    }

    /**
     * Create a failed delivery result.
     */
    public static function failure(string $error): self
    {
        return new self(successful: false, error: $error);
    }
}
