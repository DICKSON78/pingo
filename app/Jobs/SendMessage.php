<?php

namespace App\Jobs;

use App\Contracts\SmsGateway;
use App\CreditTransactionType;
use App\MessageStatus;
use App\Models\Message;
use App\RecipientStatus;
use App\Services\CreditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class SendMessage implements ShouldQueue
{
    use Queueable;

    /**
     * The maximum number of unhandled exceptions to allow.
     */
    public int $tries = 3;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 120;

    /**
     * Create a new job instance.
     */
    public function __construct(public readonly int $messageId) {}

    /**
     * Execute the job.
     */
    public function handle(SmsGateway $gateway, CreditService $creditService): void
    {
        $message = Message::with('user')->findOrFail($this->messageId);

        if (! in_array($message->status, [MessageStatus::Queued, MessageStatus::Processing], true)) {
            return;
        }

        $message->update(['status' => MessageStatus::Processing]);

        $sentCount = 0;
        $failedCount = 0;

        $message->recipients()
            ->where('status', RecipientStatus::Pending->value)
            ->chunkById(100, function ($recipients) use ($gateway, $creditService, $message, &$sentCount, &$failedCount) {
                foreach ($recipients as $recipient) {
                    $result = $message->channel === 'whatsapp'
                        ? $gateway->sendWhatsapp(
                            $recipient->phone_number,
                            (string) $message->whatsapp_template_id,
                            $recipient->template_params ?? [],
                        )
                        : $gateway->send(
                            $recipient->phone_number,
                            $message->body,
                            $message->sender_name,
                        );

                    if ($result->successful) {
                        $recipient->update([
                            'status' => RecipientStatus::Sent,
                            'gateway_message_id' => $result->gatewayMessageId,
                            'sent_at' => now(),
                        ]);
                        $sentCount++;

                        continue;
                    }

                    $recipient->update([
                        'status' => RecipientStatus::Failed,
                        'error' => $result->error,
                    ]);
                    $failedCount++;

                    $creditService->credit(
                        $message->user,
                        (int) config('sms.credits_per_sms'),
                        CreditTransactionType::Refund,
                        "Refund for failed SMS to {$recipient->phone_number}",
                    );
                }
            });

        $status = match (true) {
            $failedCount === 0 => MessageStatus::Sent,
            $sentCount === 0 => MessageStatus::Failed,
            default => MessageStatus::PartiallyFailed,
        };

        $message->update(['status' => $status]);
        $message->increment('sent_count', $sentCount);
        $message->increment('failed_count', $failedCount);
    }

    /**
     * Handle a job failure after all retries are exhausted.
     */
    public function failed(?Throwable $exception): void
    {
        Message::whereKey($this->messageId)->update(['status' => MessageStatus::Failed]);
    }
}
