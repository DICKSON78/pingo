<?php

namespace App\Actions;

use App\Exceptions\TextifyException;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\MessageStatusEvent;
use App\RecipientStatus;
use App\Services\Messaging\DeliveryErrors;
use App\Services\Textify\TextifyClient;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Applies a provider delivery report to the matching recipient.
 *
 * The provider's send response carries no message ids, so the first report for a message
 * is matched by fetching the provider's copy (number, text, time) and linking it to the
 * oldest unlinked recipient with the same number and text. Statuses only move forward, so
 * repeated, late or out-of-order reports never undo a final result.
 */
final class ApplyMessageStatus
{
    public function __construct(private readonly TextifyClient $client) {}

    /**
     * @param  array<string, mixed>  $payload  The webhook body: id and status.
     * @return bool False when no recipient matches yet, so the event should be retried later.
     *
     * @throws TextifyException
     */
    public function handle(array $payload): bool
    {
        $providerMessageId = (string) ($payload['id'] ?? '');
        $providerStatus = strtolower((string) ($payload['status'] ?? ''));
        $targetStatus = DeliveryErrors::statusFor($providerStatus);

        if ($providerMessageId === '') {
            return true;
        }

        $recipient = MessageRecipient::where('gateway_message_id', $providerMessageId)->first();
        $providerReason = null;

        if ($recipient === null || ($targetStatus !== null && in_array($targetStatus, [RecipientStatus::Failed, RecipientStatus::Undelivered], true))) {
            $details = $this->client->message($providerMessageId);
            $providerReason = $details['failure_reason'] ?? null;
            $recipient ??= $this->link($providerMessageId, $details);
        }

        if ($recipient === null) {
            return false;
        }

        if ($targetStatus === null) {
            return true;
        }

        $this->advance($recipient, $targetStatus, $providerStatus, DeliveryErrors::describe($providerStatus, $providerReason));

        return true;
    }

    /**
     * Link a provider message to the oldest unlinked recipient with the same number and text.
     *
     * @param  array<string, mixed>  $details
     */
    private function link(string $providerMessageId, array $details): ?MessageRecipient
    {
        $phoneNumber = PhoneNumber::normalize((string) ($details['phone_number'] ?? ''));

        if ($phoneNumber === null) {
            return null;
        }

        $content = trim((string) ($details['content'] ?? ''));
        $sentAfter = isset($details['created_at']) ? Carbon::parse((string) $details['created_at'])->subDay() : now()->subDays(3);

        return DB::transaction(function () use ($providerMessageId, $phoneNumber, $content, $sentAfter): ?MessageRecipient {
            $recipient = MessageRecipient::query()
                ->where('phone_number', $phoneNumber)
                ->whereNull('gateway_message_id')
                ->whereIn('status', [RecipientStatus::Sending->value, RecipientStatus::Unknown->value, RecipientStatus::Sent->value])
                ->where('created_at', '>=', $sentAfter)
                ->whereHas('message', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('channel', 'whatsapp')
                    ->orWhere('body', $content)))
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            $recipient?->update(['gateway_message_id' => $providerMessageId]);

            return $recipient;
        });
    }

    private function advance(MessageRecipient $recipient, RecipientStatus $targetStatus, string $providerStatus, ?string $description): void
    {
        DB::transaction(function () use ($recipient, $targetStatus, $providerStatus, $description): void {
            $previousStatus = MessageRecipient::whereKey($recipient->id)->lockForUpdate()->value('status');
            $now = now();

            $changed = MessageRecipient::whereKey($recipient->id)
                ->whereIn('status', $targetStatus->earlierStatusValues())
                ->update(array_filter([
                    'status' => $targetStatus->value,
                    'status_updated_at' => $now,
                    'delivered_at' => $targetStatus === RecipientStatus::Delivered ? $now : null,
                    'error' => $description,
                    'error_code' => $description !== null ? $providerStatus : null,
                    'updated_at' => $now,
                ], fn (mixed $value): bool => $value !== null));

            if ($changed === 0) {
                return;
            }

            MessageStatusEvent::create([
                'message_recipient_id' => $recipient->id,
                'status' => $targetStatus,
                'provider_status' => $providerStatus,
                'occurred_at' => $now,
            ]);

            // A message the send job could not confirm was in fact sent.
            if (in_array($previousStatus, [RecipientStatus::Sending, RecipientStatus::Unknown], true)) {
                Message::whereKey($recipient->message_id)->increment('sent_count');
            }

            match ($targetStatus) {
                RecipientStatus::Delivered => Message::whereKey($recipient->message_id)->increment('delivered_count'),
                RecipientStatus::Undelivered, RecipientStatus::Failed => Message::whereKey($recipient->message_id)->increment('undelivered_count'),
                default => null,
            };
        });
    }
}
