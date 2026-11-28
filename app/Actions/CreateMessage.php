<?php

namespace App\Actions;

use App\CreditTransactionType;
use App\Exceptions\InsufficientCreditsException;
use App\Jobs\SendMessage;
use App\MessageStatus;
use App\Models\Message;
use App\Models\User;
use App\Services\CreditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class CreateMessage
{
    public function __construct(private readonly CreditService $creditService) {}

    /**
     * Charge the user, persist a campaign and queue its recipients.
     *
     * @param  array{body: string, sender_name?: string|null, channel?: string, whatsapp_template_id?: string|null, recipients: array<int, array{phone_number: string, contact_id: int|null, template_params?: array<int, string>}>, scheduled_at?: Carbon|null}  $data
     *
     * @throws InsufficientCreditsException
     */
    public function handle(User $user, array $data): Message
    {
        $recipientCount = count($data['recipients']);
        $creditsRequired = $recipientCount * (int) config('sms.credits_per_sms');
        $scheduledAt = $data['scheduled_at'] ?? null;

        return DB::transaction(function () use ($user, $data, $recipientCount, $creditsRequired, $scheduledAt) {
            $this->creditService->debit(
                $user,
                $creditsRequired,
                CreditTransactionType::SmsSent,
                "SMS sent to {$recipientCount} recipient(s)",
            );

            $message = $user->messages()->create([
                'body' => $data['body'],
                'sender_name' => $data['sender_name'] ?? null,
                'channel' => $data['channel'] ?? 'sms',
                'whatsapp_template_id' => $data['whatsapp_template_id'] ?? null,
                'status' => $scheduledAt ? MessageStatus::Scheduled : MessageStatus::Queued,
                'scheduled_at' => $scheduledAt,
                'recipient_count' => $recipientCount,
                'credits_used' => $creditsRequired,
            ]);

            $message->recipients()->createMany($data['recipients']);

            if (! $scheduledAt) {
                SendMessage::dispatch($message->id)->afterCommit();
            }

            return $message;
        });
    }
}
