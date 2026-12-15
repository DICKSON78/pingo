<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\TextifyWebhookEvent;
use App\Models\User;
use App\RecipientStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeliveryReportTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.textify.webhook_secret', 'test-secret');
        config()->set('services.textify.api_key', 'test-key');
    }

    public function test_a_delivery_report_is_matched_to_its_recipient_and_shown_to_the_customer(): void
    {
        $recipient = $this->sentRecipient();
        $this->fakeProviderMessage('tx-1', $recipient);

        $this->report('evt-1', 'tx-1', 'delivered')->assertOk();

        $recipient->refresh();
        $this->assertSame(RecipientStatus::Delivered, $recipient->status);
        $this->assertSame('tx-1', $recipient->gateway_message_id);
        $this->assertNotNull($recipient->delivered_at);
        $this->assertSame(1, $recipient->message->fresh()->delivered_count);
        $this->assertDatabaseHas('message_status_events', ['message_recipient_id' => $recipient->id, 'status' => 'delivered', 'provider_status' => 'delivered']);

        Sanctum::actingAs($recipient->message->user, ['reports:read']);
        $this->getJson("/api/v1/messages/{$recipient->message_id}")
            ->assertOk()
            ->assertJsonPath('data.delivered_count', 1)
            ->assertJsonPath('recipients.0.status', 'delivered');
    }

    public function test_a_repeated_callback_is_ignored(): void
    {
        $recipient = $this->sentRecipient();
        $this->fakeProviderMessage('tx-1', $recipient);

        $this->report('evt-1', 'tx-1', 'delivered')->assertOk();
        $this->report('evt-1', 'tx-1', 'delivered')->assertOk()->assertJson(['duplicate' => true]);

        $this->assertSame(1, $recipient->message->fresh()->delivered_count);
        $this->assertDatabaseCount('message_status_events', 1);
    }

    public function test_a_late_report_never_undoes_a_final_status(): void
    {
        $recipient = $this->sentRecipient();
        $this->fakeProviderMessage('tx-1', $recipient);

        $this->report('evt-1', 'tx-1', 'delivered');
        $this->report('evt-2', 'tx-1', 'sent');
        $this->report('evt-3', 'tx-1', 'undelivered');

        $this->assertSame(RecipientStatus::Delivered, $recipient->fresh()->status);
        $this->assertSame(0, $recipient->message->fresh()->undelivered_count);
    }

    public function test_an_undelivered_message_gets_a_readable_reason_and_is_not_refunded(): void
    {
        $recipient = $this->sentRecipient();
        $recipient->message->user->forceFill(['credits' => 0])->save();
        $this->fakeProviderMessage('tx-1', $recipient, failureReason: 'Absent subscriber');

        $this->report('evt-1', 'tx-1', 'undelivered');

        $recipient->refresh();
        $this->assertSame(RecipientStatus::Undelivered, $recipient->status);
        $this->assertStringContainsString('could not be reached', (string) $recipient->error);
        $this->assertStringContainsString('Absent subscriber', (string) $recipient->error);
        $this->assertSame(0, $recipient->message->user->fresh()->credits);
    }

    public function test_an_unconfirmed_message_counts_as_sent_once_its_report_arrives(): void
    {
        $recipient = $this->sentRecipient(RecipientStatus::Unknown);
        $this->fakeProviderMessage('tx-1', $recipient);

        $this->report('evt-1', 'tx-1', 'delivered');

        $this->assertSame(RecipientStatus::Delivered, $recipient->fresh()->status);
        $this->assertSame(1, $recipient->message->fresh()->sent_count);
    }

    public function test_a_report_that_arrives_before_its_message_is_parked_and_retried(): void
    {
        $user = User::factory()->create();
        Http::fake(['*/messages/tx-9' => Http::response(['success' => true, 'data' => [
            'id' => 'tx-9', 'phone_number' => '255712000009', 'content' => 'Late text', 'status' => 'delivered', 'created_at' => now()->toIso8601String(),
        ]])]);

        $this->report('evt-9', 'tx-9', 'delivered')->assertOk();

        $event = TextifyWebhookEvent::where('event_id', 'evt-9')->firstOrFail();
        $this->assertNull($event->processed_at);

        $message = Message::factory()->for($user)->create(['body' => 'Late text', 'sent_count' => 1]);
        $recipient = MessageRecipient::factory()->create(['message_id' => $message->id, 'phone_number' => '255712000009', 'gateway_message_id' => null]);

        $this->travel(11)->minutes();
        $this->artisan('provider:retry-events')->assertSuccessful();

        $this->assertNotNull($event->fresh()->processed_at);
        $this->assertSame(RecipientStatus::Delivered, $recipient->fresh()->status);
    }

    public function test_an_unknown_provider_status_changes_nothing(): void
    {
        $recipient = $this->sentRecipient();
        $this->fakeProviderMessage('tx-1', $recipient);

        $this->report('evt-1', 'tx-1', 'processing_status')->assertOk();

        $this->assertSame(RecipientStatus::Sent, $recipient->fresh()->status);
        $this->assertNotNull(TextifyWebhookEvent::where('event_id', 'evt-1')->value('processed_at'));
    }

    public function test_a_report_with_a_bad_signature_is_rejected(): void
    {
        $raw = json_encode(['entity' => 'messages', 'id' => 'tx-1', 'status' => 'delivered']);

        $this->call('POST', route('webhooks.purchase'), [], [], [], [
            'HTTP_X_TEXTIFY_TIMESTAMP' => (string) time(),
            'HTTP_X_TEXTIFY_SIGNATURE' => 'v1=forged',
            'HTTP_X_TEXTIFY_EVENT_ID' => 'evt-forged',
            'CONTENT_TYPE' => 'application/json',
        ], $raw)->assertForbidden();

        $this->assertDatabaseCount('textify_webhook_events', 0);
    }

    public function test_the_campaign_page_filters_recipients_by_delivery_status(): void
    {
        $message = Message::factory()->for(User::factory())->create();
        MessageRecipient::factory()->count(2)->create(['message_id' => $message->id, 'status' => RecipientStatus::Delivered]);
        MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'status' => RecipientStatus::Undelivered,
            'error' => 'The phone could not be reached.',
        ]);

        $this->actingAs($message->user)
            ->get(route('messages.show', ['message' => $message, 'status' => 'undelivered']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Messages/Show')
                ->where('statusFilter', 'undelivered')
                ->has('recipients.data', 1)
                ->where('recipients.data.0.status_label', 'Undelivered')
                ->where('recipients.data.0.error', 'The phone could not be reached.')
                ->where('statuses', fn ($statuses) => collect($statuses)->firstWhere('value', 'delivered')['count'] === 2));

        $this->actingAs($message->user)
            ->get(route('messages.show', ['message' => $message, 'status' => 'nonsense']))
            ->assertInertia(fn (Assert $page) => $page->where('statusFilter', null)->has('recipients.data', 3));
    }

    private function sentRecipient(RecipientStatus $status = RecipientStatus::Sent): MessageRecipient
    {
        $message = Message::factory()->for(User::factory())->create(['body' => 'Habari Asha', 'sent_count' => $status === RecipientStatus::Sent ? 1 : 0]);

        return MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'phone_number' => '255712345678',
            'status' => $status,
            'gateway_message_id' => null,
        ]);
    }

    private function fakeProviderMessage(string $providerId, MessageRecipient $recipient, ?string $failureReason = null): void
    {
        Http::fake(["*/messages/{$providerId}" => Http::response(['success' => true, 'data' => [
            'id' => $providerId,
            'phone_number' => $recipient->phone_number,
            'content' => $recipient->message->body,
            'status' => 'sent',
            'failure_reason' => $failureReason,
            'created_at' => now()->toIso8601String(),
        ]])]);
    }

    private function report(string $eventId, string $providerId, string $status): TestResponse
    {
        $raw = json_encode(['entity' => 'messages', 'id' => $providerId, 'status' => $status, 'event_id' => $eventId]);
        $timestamp = (string) time();

        return $this->call('POST', route('webhooks.purchase'), [], [], [], [
            'HTTP_X_TEXTIFY_TIMESTAMP' => $timestamp,
            'HTTP_X_TEXTIFY_SIGNATURE' => 'v1='.hash_hmac('sha256', $timestamp.'.'.$raw, 'test-secret'),
            'HTTP_X_TEXTIFY_EVENT_ID' => $eventId,
            'CONTENT_TYPE' => 'application/json',
        ], $raw);
    }
}
