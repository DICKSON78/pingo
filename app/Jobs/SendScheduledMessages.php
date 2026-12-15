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
     *
     * Each campaign is claimed with a conditional update, so overlapping runs can never
     * queue the same campaign twice.
     */
    public function handle(): void
    {
        Message::where('status', MessageStatus::Scheduled->value)
            ->where('scheduled_at', '<=', now())
            ->chunkById(100, function ($messages) {
                foreach ($messages as $message) {
                    $claimed = Message::whereKey($message->id)
                        ->where('status', MessageStatus::Scheduled->value)
                        ->update(['status' => MessageStatus::Queued->value, 'updated_at' => now()]);

                    if ($claimed === 1) {
                        SendMessage::dispatch($message->id);
                    }
                }
            });
    }
}
