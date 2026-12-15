<?php

namespace App\Services\Sms;

/**
 * Messages that share a channel, sender and template, sent in one provider request.
 */
final readonly class SmsBatch
{
    /**
     * @param  array<int, OutgoingSms>  $messages
     */
    public function __construct(
        public string $channel,
        public ?string $senderName,
        public ?string $templateId,
        public array $messages,
    ) {}

    /**
     * The same batch with only the given message, used to retry recipients one at a time.
     */
    public function only(OutgoingSms $message): self
    {
        return new self($this->channel, $this->senderName, $this->templateId, [$message]);
    }
}
