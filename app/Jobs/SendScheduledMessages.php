<?php

namespace App\Jobs;

use App\MessageStatus;
use App\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SendScheduledMessages implements ShouldQueue
{
    use Queueable;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Message::where('status', MessageStatus::Scheduled->value)
            ->where('scheduled_at', '<=', now())
            ->chunkById(100, function ($messages) {
                foreach ($messages as $message) {
                    $message->update(['status' => MessageStatus::Queued]);

                    SendMessage::dispatch($message->id)->afterCommit();
                }
            });
    }
}
