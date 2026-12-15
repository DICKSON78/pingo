<?php

namespace App\Contracts;

use App\Services\Sms\SmsBatch;
use App\Services\Sms\SmsBatchResult;

/**
 * Transport for SMS and WhatsApp template messages.
 */
interface SmsGateway
{
    /**
     * The most messages one sendBatch() call may carry.
     */
    public function maxBatchSize(): int;

    /**
     * Send a single message. The idempotency key makes a retry after a timeout safe.
     */
    public function sendOne(SmsBatch $batch, string $idempotencyKey): SmsBatchResult;

    /**
     * Send many messages in one request. Repeating it with the same key sends nothing twice.
     */
    public function sendBatch(SmsBatch $batch, string $idempotencyKey): SmsBatchResult;
}
