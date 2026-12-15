<?php

namespace App\Actions;

use App\CreditTransactionType;
use App\Exceptions\InsufficientCreditsException;
use App\Jobs\SendMessage;
use App\MessageStatus;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\User;
use App\RecipientStatus;
use App\Services\Billing\Pricing;
use App\Services\CreditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class CreateMessage
{
    /**
     * Recipients are written in batches of this size, so large campaigns need few queries.
     */
    private const INSERT_BATCH_SIZE = 1000;

    public function __construct(
        private readonly CreditService $creditService,
        private readonly Pricing $pricing,
    ) {}

    /**
     * Charge the user, persist a campaign and queue its recipients, all in one transaction.
     *
     * @param  array{body: string, sender_name?: string|null, channel?: string, whatsapp_template_id?: string|null, recipients: array<int, array{phone_number: string, contact_id: int|null, template_params?: array<int, string>}>, scheduled_at?: Carbon|null}  $data
     *
     * @throws InsufficientCreditsException
     */
    public function handle(User $user, array $data): Message
    {
        $channel = $data['channel'] ?? 'sms';
        $recipientCount = count($data['recipients']);
        $segmentCount = $channel === 'whatsapp' ? 1 : max(1, $this->pricing->segments($data['body'])->segments);
        $creditsPerRecipient = $this->pricing->creditsPerRecipient($channel, $data['body']);
        $creditsRequired = $recipientCount * $creditsPerRecipient;
        $scheduledAt = $data['scheduled_at'] ?? null;

        $description = $channel === 'whatsapp'
            ? "WhatsApp template to {$recipientCount} recipient(s)"
            : "SMS to {$recipientCount} recipient(s), {$segmentCount} part(s) each";

        return DB::transaction(function () use ($user, $data, $channel, $recipientCount, $segmentCount, $creditsPerRecipient, $creditsRequired, $scheduledAt, $description) {
            $this->creditService->debit($user, $creditsRequired, CreditTransactionType::SmsSent, $description);

            $message = $user->messages()->create([
                'body' => $data['body'],
                'sender_name' => $data['sender_name'] ?? null,
                'channel' => $channel,
                'whatsapp_template_id' => $data['whatsapp_template_id'] ?? null,
                'status' => $scheduledAt ? MessageStatus::Scheduled : MessageStatus::Queued,
                'scheduled_at' => $scheduledAt,
                'recipient_count' => $recipientCount,
                'segment_count' => $segmentCount,
                'credits_per_recipient' => $creditsPerRecipient,
                'credits_used' => $creditsRequired,
            ]);

            $now = now();

            foreach (array_chunk($data['recipients'], self::INSERT_BATCH_SIZE) as $batch) {
                MessageRecipient::insert(array_map(fn (array $recipient): array => [
                    'message_id' => $message->id,
                    'contact_id' => $recipient['contact_id'] ?? null,
                    'phone_number' => $recipient['phone_number'],
                    'template_params' => isset($recipient['template_params']) ? json_encode($recipient['template_params']) : null,
                    'status' => RecipientStatus::Pending->value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $batch));
            }

            if (! $scheduledAt) {
                SendMessage::dispatch($message->id)->afterCommit();
            }

            return $message;
        });
    }
}
