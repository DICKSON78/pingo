<?php

namespace Tests\Feature;

use App\Contracts\SmsGateway;
use App\Jobs\SendMessage;
use App\MessageStatus;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\User;
use App\RecipientStatus;
use App\Services\CreditService;
use App\Services\Sms\SmsDeliveryResult;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SendMessageTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_marks_delivered_recipients_as_sent(): void
    {
        $user = User::factory()->create();
        $message = Message::factory()->for($user)->create([
            'status' => MessageStatus::Queued,
            'recipient_count' => 2,
            'sent_count' => 0,
        ]);
        MessageRecipient::factory()->count(2)->create([
            'message_id' => $message->id,
            'status' => RecipientStatus::Pending,
        ]);

        $gateway = $this->mock(SmsGateway::class);
        $gateway->shouldReceive('send')->twice()->andReturn(SmsDeliveryResult::success('gw-123'));

        (new SendMessage($message->id))->handle($gateway, app(CreditService::class));

        $this->assertSame(MessageStatus::Sent, $message->fresh()->status);
        $this->assertSame(2, $message->fresh()->sent_count);
        $this->assertSame(2, MessageRecipient::where('message_id', $message->id)->where('status', RecipientStatus::Sent)->count());
    }

    public function test_refunds_credits_for_a_failed_delivery(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => 9])->save();
        $message = Message::factory()->for($user)->create([
            'status' => MessageStatus::Queued,
            'recipient_count' => 1,
        ]);
        MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'status' => RecipientStatus::Pending,
        ]);

        $gateway = $this->mock(SmsGateway::class);
        $gateway->shouldReceive('send')->once()->andReturn(SmsDeliveryResult::failure('Gateway unavailable'));

        (new SendMessage($message->id))->handle($gateway, app(CreditService::class));

        $this->assertSame(10, $user->fresh()->credits);
        $this->assertSame(MessageStatus::Failed, $message->fresh()->status);
        $this->assertDatabaseHas('message_recipients', [
            'message_id' => $message->id,
            'status' => 'failed',
            'error' => 'Gateway unavailable',
        ]);
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => 'refund',
            'amount' => 1,
        ]);
    }
}
