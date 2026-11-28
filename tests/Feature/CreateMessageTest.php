<?php

namespace Tests\Feature;

use App\Actions\CreateMessage;
use App\Exceptions\InsufficientCreditsException;
use App\Jobs\SendMessage;
use App\MessageStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CreateMessageTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_debits_credits_and_queues_a_campaign(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => 10])->save();

        Queue::fake();

        $message = app(CreateMessage::class)->handle($user, [
            'body' => 'Habari Pingo!',
            'recipients' => [
                ['phone_number' => '+255700000001', 'contact_id' => null],
                ['phone_number' => '+255700000002', 'contact_id' => null],
            ],
        ]);

        $this->assertSame(8, $user->fresh()->credits);
        $this->assertSame(MessageStatus::Queued, $message->status);
        $this->assertSame(2, $message->recipient_count);
        $this->assertSame(2, $message->credits_used);
        $this->assertDatabaseCount('message_recipients', 2);
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => 'sms_sent',
            'amount' => -2,
            'balance_after' => 8,
        ]);
        Queue::assertPushed(SendMessage::class, fn (SendMessage $job) => $job->messageId === $message->id);
    }

    public function test_rejects_a_campaign_when_credits_are_insufficient(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => 1])->save();

        Queue::fake();

        try {
            app(CreateMessage::class)->handle($user, [
                'body' => 'Habari Pingo!',
                'recipients' => [
                    ['phone_number' => '+255700000001', 'contact_id' => null],
                    ['phone_number' => '+255700000002', 'contact_id' => null],
                ],
            ]);
            $this->fail('Expected the campaign to be rejected.');
        } catch (InsufficientCreditsException $exception) {
            $this->assertSame(2, $exception->required);
            $this->assertSame(1, $exception->available);
        }

        $this->assertSame(1, $user->fresh()->credits);
        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('credit_transactions', 0);
        Queue::assertNothingPushed();
    }

    public function test_scheduled_campaign_does_not_dispatch_immediately(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => 5])->save();

        Queue::fake();

        $message = app(CreateMessage::class)->handle($user, [
            'body' => 'Habari Pingo!',
            'recipients' => [['phone_number' => '+255700000001', 'contact_id' => null]],
            'scheduled_at' => now()->addDay(),
        ]);

        $this->assertSame(MessageStatus::Scheduled, $message->status);
        $this->assertNotNull($message->scheduled_at);
        Queue::assertNotPushed(SendMessage::class);
    }
}
