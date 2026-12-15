<?php

namespace Tests\Fakes;

use App\Contracts\SmsGateway;
use App\Services\Sms\SmsBatch;
use App\Services\Sms\SmsBatchResult;
use Closure;

/**
 * Records every provider call and answers with scripted results.
 */
final class FakeSmsGateway implements SmsGateway
{
    /**
     * @var array<int, array{method: string, key: string, phones: array<int, string>}>
     */
    public array $calls = [];

    /**
     * @param  (Closure(SmsBatch, string): SmsBatchResult)|null  $respond
     */
    public function __construct(
        private readonly int $batchSize = 100,
        private ?Closure $respond = null,
    ) {}

    /**
     * @param  Closure(SmsBatch, string): SmsBatchResult  $respond
     */
    public function respondWith(Closure $respond): self
    {
        $this->respond = $respond;

        return $this;
    }

    public function maxBatchSize(): int
    {
        return $this->batchSize;
    }

    public function sendOne(SmsBatch $batch, string $idempotencyKey): SmsBatchResult
    {
        return $this->record('one', $batch, $idempotencyKey);
    }

    public function sendBatch(SmsBatch $batch, string $idempotencyKey): SmsBatchResult
    {
        return $this->record('batch', $batch, $idempotencyKey);
    }

    private function record(string $method, SmsBatch $batch, string $idempotencyKey): SmsBatchResult
    {
        $this->calls[] = [
            'method' => $method,
            'key' => $idempotencyKey,
            'phones' => array_map(fn ($message) => $message->phoneNumber, $batch->messages),
        ];

        return $this->respond !== null ? ($this->respond)($batch, $idempotencyKey) : SmsBatchResult::accepted();
    }
}
