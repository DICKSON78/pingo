<?php

namespace Tests\Feature;

use App\Jobs\SendMessage;
use App\Jobs\SendScheduledMessages;
use App\MessageStatus;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ScheduledMessagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dispatches_only_due_scheduled_campaigns(): void
    {
        $user = User::factory()->create();
        $dueMessage = Message::factory()->for($user)->create([
            'status' => MessageStatus::Scheduled,
            'scheduled_at' => now()->subMinute(),
        ]);
        $futureMessage = Message::factory()->for($user)->create([
            'status' => MessageStatus::Scheduled,
            'scheduled_at' => now()->addDay(),
        ]);

        Queue::fake();

        (new SendScheduledMessages)->handle();

        Queue::assertPushed(SendMessage::class, fn (SendMessage $job) => $job->messageId === $dueMessage->id);
        $this->assertSame(MessageStatus::Queued, $dueMessage->fresh()->status);
        $this->assertSame(MessageStatus::Scheduled, $futureMessage->fresh()->status);
    }

    public function test_a_due_campaign_is_dispatched_only_once_across_runs(): void
    {
        $message = Message::factory()->create([
            'status' => MessageStatus::Scheduled,
            'scheduled_at' => now()->subMinute(),
        ]);

        Queue::fake();

        (new SendScheduledMessages)->handle();
        (new SendScheduledMessages)->handle();

        Queue::assertPushed(SendMessage::class, 1);
        $this->assertSame(MessageStatus::Queued, $message->fresh()->status);
    }
}
