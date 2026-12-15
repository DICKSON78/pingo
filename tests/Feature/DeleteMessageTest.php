<?php

namespace Tests\Feature;

use App\MessageStatus;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\User;
use App\RecipientStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DeleteMessageTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_deleting_a_scheduled_campaign_refunds_its_unsent_messages(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => 5])->save();
        $message = Message::factory()->for($user)->create([
            'status' => MessageStatus::Scheduled,
            'scheduled_at' => now()->addDay(),
            'recipient_count' => 3,
            'sent_count' => 0,
        ]);
        MessageRecipient::factory()->count(3)->create([
            'message_id' => $message->id,
            'status' => RecipientStatus::Pending,
        ]);

        $this->actingAs($user)
            ->delete(route('messages.destroy', $message))
            ->assertRedirect(route('messages.index'))
            ->assertSessionHas('flash.message', 'Campaign deleted. 3 unsent message(s) were refunded.');

        $this->assertModelMissing($message);
        $this->assertSame(8, $user->fresh()->credits);
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => 'refund',
            'amount' => 3,
        ]);
    }

    public function test_deleting_a_sent_campaign_does_not_refund_anything(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => 5])->save();
        $message = Message::factory()->for($user)->create(['status' => MessageStatus::Sent]);
        MessageRecipient::factory()->count(3)->create(['message_id' => $message->id]);

        $this->actingAs($user)
            ->delete(route('messages.destroy', $message))
            ->assertSessionHas('flash.message', 'Campaign deleted.');

        $this->assertModelMissing($message);
        $this->assertSame(5, $user->fresh()->credits);
    }

    public function test_a_campaign_that_is_being_sent_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $message = Message::factory()->for($user)->create(['status' => MessageStatus::Processing]);

        $this->actingAs($user)
            ->delete(route('messages.destroy', $message))
            ->assertSessionHas('flash.type', 'error');

        $this->assertModelExists($message);
    }

    public function test_user_cannot_delete_another_users_campaign(): void
    {
        $message = Message::factory()->create(['status' => MessageStatus::Sent]);

        $this->actingAs(User::factory()->create())
            ->delete(route('messages.destroy', $message))
            ->assertNotFound();

        $this->assertModelExists($message);
    }

    public function test_owner_can_view_their_campaign(): void
    {
        $message = Message::factory()->create(['status' => MessageStatus::Sent]);

        $this->actingAs($message->user)->get(route('messages.show', $message))->assertOk();
    }

    public function test_user_cannot_view_another_users_campaign(): void
    {
        $message = Message::factory()->create(['status' => MessageStatus::Sent]);

        $this->actingAs(User::factory()->create())->get(route('messages.show', $message))->assertNotFound();
    }
}
