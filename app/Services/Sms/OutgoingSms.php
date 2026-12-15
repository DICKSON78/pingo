<?php

namespace App\Services\Sms;

/**
 * One recipient's message inside a batch.
 */
final readonly class OutgoingSms
{
    /**
     * @param  array<int, string>  $templateParams  Values for a WhatsApp template's placeholders.
     */
    public function __construct(
        public int $recipientId,
        public string $phoneNumber,
        public string $body,
        public array $templateParams = [],
    ) {}
}
