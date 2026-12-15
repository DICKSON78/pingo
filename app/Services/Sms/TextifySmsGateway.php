<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use App\Exceptions\TextifyException;
use App\Services\Textify\TextifyClient;

final class TextifySmsGateway implements SmsGateway
{
    public function __construct(
        private readonly TextifyClient $client,
        private readonly string $senderName,
        private readonly int $batchSize = 500,
    ) {}

    public function maxBatchSize(): int
    {
        return max(1, $this->batchSize);
    }

    public function sendOne(SmsBatch $batch, string $idempotencyKey): SmsBatchResult
    {
        return $this->sendBatch($batch, $idempotencyKey);
    }

    /**
     * The provider creates a batch atomically and returns no per-message ids; ids arrive
     * later through delivery-status webhooks.
     */
    public function sendBatch(SmsBatch $batch, string $idempotencyKey): SmsBatchResult
    {
        $payload = $batch->channel === 'whatsapp'
            ? [
                'channel' => 'whatsapp',
                'template_id' => $batch->templateId,
                'whatsapp_source' => 'default',
                'messages' => array_map(fn (OutgoingSms $message): array => [
                    'receiver' => $message->phoneNumber,
                    'template_params' => ['body' => array_values($message->templateParams)],
                ], $batch->messages),
            ]
            : [
                'sender_name' => $batch->senderName ?: $this->senderName,
                'is_scheduled' => false,
                'messages' => array_map(fn (OutgoingSms $message): array => [
                    'receiver' => $message->phoneNumber,
                    'content' => $message->body,
                ], $batch->messages),
            ];

        try {
            $this->client->sendMessages($payload, $idempotencyKey);
        } catch (TextifyException $exception) {
            return $exception->isRetryable()
                ? SmsBatchResult::retryable($exception->getMessage(), $exception->errorCode)
                : SmsBatchResult::rejected($exception->getMessage(), $exception->errorCode);
        }

        return SmsBatchResult::accepted();
    }
}
