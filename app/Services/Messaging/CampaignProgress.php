<?php

namespace App\Services\Messaging;

use App\CreditTransactionType;
use App\MessageStatus;
use App\Models\Message;
use App\RecipientStatus;
use App\Services\CreditService;
use Illuminate\Support\Facades\DB;

/**
 * Moves recipients through the send pipeline and keeps the campaign's counts, refunds and
 * final status consistent. Every change is a conditional update on the recipients' current
 * status, so repeating a step (a retried job, a duplicate webhook) changes nothing.
 */
final class CampaignProgress
{
    public function __construct(private readonly CreditService $creditService) {}

    /**
     * Mark recipients the provider accepted.
     *
     * @param  array<int, int>  $recipientIds
     * @param  array<int, string|null>  $providerMessageIds  Keyed by recipient id.
     */
    public function markSent(Message $message, array $recipientIds, array $providerMessageIds = []): int
    {
        if ($recipientIds === []) {
            return 0;
        }

        $now = now();
        $sentCount = 0;

        if (array_filter($providerMessageIds) === []) {
            $sentCount = $message->recipients()
                ->whereKey($recipientIds)
                ->where('status', RecipientStatus::Sending->value)
                ->update([
                    'status' => RecipientStatus::Sent->value,
                    'sent_at' => $now,
                    'status_updated_at' => $now,
                    'updated_at' => $now,
                ]);
        } else {
            foreach ($recipientIds as $recipientId) {
                $sentCount += $message->recipients()
                    ->whereKey($recipientId)
                    ->where('status', RecipientStatus::Sending->value)
                    ->update([
                        'status' => RecipientStatus::Sent->value,
                        'gateway_message_id' => $providerMessageIds[$recipientId] ?? null,
                        'sent_at' => $now,
                        'status_updated_at' => $now,
                        'updated_at' => $now,
                    ]);
            }
        }

        if ($sentCount > 0) {
            $message->increment('sent_count', $sentCount);
        }

        return $sentCount;
    }

    /**
     * Mark recipients that will not be sent and refund them in a single ledger entry.
     *
     * @param  array<int, int>  $recipientIds
     * @param  array<int, RecipientStatus>  $fromStatuses
     */
    public function markFailed(Message $message, array $recipientIds, string $error, ?string $errorCode = null, array $fromStatuses = [RecipientStatus::Sending]): int
    {
        if ($recipientIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($message, $recipientIds, $error, $errorCode, $fromStatuses): int {
            $now = now();

            $failedCount = $message->recipients()
                ->whereKey($recipientIds)
                ->whereIn('status', array_map(fn (RecipientStatus $status): string => $status->value, $fromStatuses))
                ->update([
                    'status' => RecipientStatus::Failed->value,
                    'error' => mb_substr($error, 0, 1000),
                    'error_code' => $errorCode !== null ? mb_substr($errorCode, 0, 50) : null,
                    'status_updated_at' => $now,
                    'updated_at' => $now,
                ]);

            if ($failedCount === 0) {
                return 0;
            }

            $message->increment('failed_count', $failedCount);

            $this->creditService->credit(
                $message->user()->firstOrFail(),
                $failedCount * $message->credits_per_recipient,
                CreditTransactionType::Refund,
                "Refund for {$failedCount} failed message(s) in campaign #{$message->id}",
            );

            return $failedCount;
        });
    }

    /**
     * Mark recipients whose outcome the provider never confirmed. They are not refunded yet:
     * a delivery report may still arrive, and ReconcileUnconfirmedRecipients settles the rest.
     *
     * @param  array<int, int>  $recipientIds
     */
    public function markUnknown(Message $message, array $recipientIds, string $error): int
    {
        $now = now();

        return $message->recipients()
            ->whereKey($recipientIds)
            ->where('status', RecipientStatus::Sending->value)
            ->update([
                'status' => RecipientStatus::Unknown->value,
                'error' => mb_substr($error, 0, 1000),
                'status_updated_at' => $now,
                'updated_at' => $now,
            ]);
    }

    /**
     * Give the campaign its final status once no recipient is waiting to be sent.
     */
    public function finalizeIfDone(Message $message): void
    {
        $stillSending = $message->recipients()
            ->whereIn('status', [RecipientStatus::Pending->value, RecipientStatus::Sending->value])
            ->exists();

        if ($stillSending) {
            return;
        }

        $fresh = $message->fresh();

        if ($fresh === null) {
            return;
        }

        $unconfirmed = $fresh->recipients()->where('status', RecipientStatus::Unknown->value)->exists();

        $status = match (true) {
            $fresh->failed_count === 0 => MessageStatus::Sent,
            $fresh->sent_count === 0 && ! $unconfirmed => MessageStatus::Failed,
            default => MessageStatus::PartiallyFailed,
        };

        Message::whereKey($fresh->id)
            ->whereIn('status', [MessageStatus::Queued->value, MessageStatus::Processing->value])
            ->update(['status' => $status->value, 'updated_at' => now()]);
    }
}
