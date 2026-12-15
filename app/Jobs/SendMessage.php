<?php

namespace App\Jobs;

use App\Contracts\SmsGateway;
use App\MessageStatus;
use App\Models\Message;
use App\RecipientStatus;
use App\Services\Messaging\CampaignProgress;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

/**
 * Splits a campaign into provider-sized batches and queues one job per batch, so one
 * failing batch never stops the rest of the campaign.
 */
final class SendMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public readonly int $messageId) {}

    /**
     * Never let two workers split the same campaign at once.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping((string) $this->messageId))
                ->dontRelease()
                ->expireAfter($this->timeout + 30),
        ];
    }

    public function handle(SmsGateway $gateway, CampaignProgress $progress): void
    {
        $message = Message::find($this->messageId);

        if ($message === null || ! in_array($message->status, [MessageStatus::Queued, MessageStatus::Processing], true)) {
            return;
        }

        $message->update(['status' => MessageStatus::Processing]);

        $batchSize = $gateway->maxBatchSize();

        while (true) {
            $recipientIds = $message->recipients()
                ->where('status', RecipientStatus::Pending->value)
                ->orderBy('id')
                ->limit($batchSize)
                ->pluck('id')
                ->all();

            if ($recipientIds === []) {
                break;
            }

            // Claim the batch first, so a retried split never queues the same recipients twice.
            $message->recipients()
                ->whereKey($recipientIds)
                ->where('status', RecipientStatus::Pending->value)
                ->update(['status' => RecipientStatus::Sending->value, 'updated_at' => now()]);

            SendMessageBatch::dispatch($message->id, $recipientIds);
        }

        $progress->finalizeIfDone($message);
    }

    /**
     * If the campaign could not be split at all, refund everyone still waiting.
     */
    public function failed(?Throwable $exception): void
    {
        $message = Message::find($this->messageId);

        if ($message === null) {
            return;
        }

        $progress = app(CampaignProgress::class);
        $pendingIds = $message->recipients()->where('status', RecipientStatus::Pending->value)->pluck('id')->all();

        $progress->markFailed($message, $pendingIds, 'Sending stopped after repeated errors.', fromStatuses: [RecipientStatus::Pending]);
        $progress->finalizeIfDone($message);
    }
}
