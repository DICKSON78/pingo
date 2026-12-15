<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * A zero-cost gateway used for local development and tests.
 *
 * It records every message in the application log instead of contacting a
 * real SMS provider, and can simulate failed batches through configuration.
 */
final class LogSmsGateway implements SmsGateway
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly float $failureRate = 0.0,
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

    public function sendBatch(SmsBatch $batch, string $idempotencyKey): SmsBatchResult
    {
        if ($this->failureRate > 0 && mt_rand() / mt_getrandmax() < $this->failureRate) {
            return SmsBatchResult::rejected('Simulated gateway failure.');
        }

        $ids = [];

        foreach ($batch->messages as $message) {
            $ids[$message->recipientId] = (string) Str::uuid();
        }

        $this->logger->info('[Pingo SMS] Batch delivered', [
            'channel' => $batch->channel,
            'idempotency_key' => $idempotencyKey,
            'sender_name' => $batch->senderName,
            'template_id' => $batch->templateId,
            'count' => count($batch->messages),
            'to' => array_map(fn (OutgoingSms $message): string => $message->phoneNumber, $batch->messages),
            'body' => $batch->messages[0]->body ?? null,
        ]);

        return SmsBatchResult::accepted($ids);
    }
}
