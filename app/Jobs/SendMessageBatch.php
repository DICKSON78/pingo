<?php

namespace App\Jobs;

use App\Contracts\SmsGateway;
use App\Exceptions\RetryableSendException;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\RecipientStatus;
use App\Services\Messaging\CampaignProgress;
use App\Services\Sms\OutgoingSms;
use App\Services\Sms\SmsBatch;
use App\Services\Sms\SmsBatchResult;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Throwable;

/**
 * Sends one batch of a campaign in a single provider request.
 *
 * The idempotency key is fixed when the batch is queued, so retries after a timeout or a
 * provider error never send or charge a message twice. Only provider-side and rate-limit
 * errors are retried; a refused batch is retried one recipient at a time to isolate bad
 * numbers, and anything definitively refused is refunded.
 */
final class SendMessageBatch implements ShouldQueue
{
    use Queueable;

    /**
     * Provider or network errors allowed before the batch gives up.
     */
    public int $maxExceptions = 5;

    public int $timeout = 120;

    /**
     * @param  array<int, int>  $recipientIds
     */
    public function __construct(
        public readonly int $messageId,
        public readonly array $recipientIds,
    ) {}

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new RateLimited('textify-sms')];
    }

    /**
     * Waiting for the rate limiter does not count as a failure, so retry by time, not attempts.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(6);
    }

    /**
     * Exponential backoff between retries of provider or network errors.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [15, 60, 240, 900, 1800];
    }

    public function idempotencyKey(): string
    {
        return 'pingo-'.$this->messageId.'-'.$this->recipientIds[0].'-'.$this->recipientIds[array_key_last($this->recipientIds)].'-'.count($this->recipientIds);
    }

    /**
     * @throws RetryableSendException
     */
    public function handle(SmsGateway $gateway, CampaignProgress $progress): void
    {
        $message = Message::find($this->messageId);

        if ($message === null) {
            return;
        }

        $recipients = $message->recipients()
            ->whereKey($this->recipientIds)
            ->where('status', RecipientStatus::Sending->value)
            ->orderBy('id')
            ->get(['id', 'phone_number', 'template_params']);

        if ($recipients->isNotEmpty()) {
            $batch = new SmsBatch(
                channel: $message->channel,
                senderName: $message->sender_name,
                templateId: $message->whatsapp_template_id,
                messages: $recipients->map(fn (MessageRecipient $recipient): OutgoingSms => new OutgoingSms(
                    $recipient->id,
                    $recipient->phone_number,
                    $message->body,
                    $recipient->template_params ?? [],
                ))->all(),
            );

            $result = count($batch->messages) === 1
                ? $gateway->sendOne($batch, $this->idempotencyKey())
                : $gateway->sendBatch($batch, $this->idempotencyKey());

            if ($result->isRecipientValidationError() && count($batch->messages) > 1) {
                $this->sendOneByOne($gateway, $progress, $message, $batch);
            } else {
                $this->apply($progress, $message, $batch->messages, $result);
            }
        }

        $progress->finalizeIfDone($message);
    }

    /**
     * After repeated provider errors, leave the batch unconfirmed rather than refunding it:
     * the provider may have accepted it, and its delivery reports will say.
     */
    public function failed(?Throwable $exception): void
    {
        $message = Message::find($this->messageId);

        if ($message === null) {
            return;
        }

        $progress = app(CampaignProgress::class);
        $progress->markUnknown($message, $this->recipientIds, 'The provider did not confirm this message. It will be checked against delivery reports.');
        $progress->finalizeIfDone($message);
    }

    /**
     * Find the bad numbers in a refused batch by sending each message on its own.
     *
     * @throws RetryableSendException
     */
    private function sendOneByOne(SmsGateway $gateway, CampaignProgress $progress, Message $message, SmsBatch $batch): void
    {
        foreach ($batch->messages as $outgoing) {
            $result = $gateway->sendOne($batch->only($outgoing), 'pingo-'.$message->id.'-r'.$outgoing->recipientId);

            $this->apply($progress, $message, [$outgoing], $result);
        }
    }

    /**
     * @param  array<int, OutgoingSms>  $messages
     *
     * @throws RetryableSendException
     */
    private function apply(CampaignProgress $progress, Message $message, array $messages, SmsBatchResult $result): void
    {
        $recipientIds = array_map(fn (OutgoingSms $outgoing): int => $outgoing->recipientId, $messages);

        if ($result->isRetryable()) {
            throw new RetryableSendException((string) $result->error);
        }

        if ($result->isAccepted()) {
            $progress->markSent($message, $recipientIds, $result->providerMessageIds);

            return;
        }

        $progress->markFailed($message, $recipientIds, (string) $result->error, $result->errorCode);
    }
}
