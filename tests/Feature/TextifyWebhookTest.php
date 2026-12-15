<?php

namespace Tests\Feature;

use App\Models\SmsPurchase;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TextifyWebhookTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function callWebhook(string $raw, string $timestamp, string $signature, string $eventId)
    {
        return $this->call('POST', route('webhooks.purchase'), [], [], [], [
            'HTTP_X_TEXTIFY_TIMESTAMP' => $timestamp,
            'HTTP_X_TEXTIFY_SIGNATURE' => "v1={$signature}",
            'HTTP_X_TEXTIFY_EVENT_ID' => $eventId,
            'CONTENT_TYPE' => 'application/json',
        ], $raw);
    }

    public function test_paid_webhook_credits_the_wallet_once(): void
    {
        config()->set('services.textify.webhook_secret', 'test-secret');

        $user = User::factory()->create();
        $user->forceFill(['credits' => 0])->save();

        $purchase = SmsPurchase::factory()->for($user)->create([
            'provider_purchase_id' => 'purchase-123',
            'quantity' => 500,
            'status' => 'pending',
        ]);

        $raw = json_encode([
            'entity' => 'purchases',
            'id' => 'purchase-123',
            'status' => 'paid',
            'event_id' => 'event-123',
        ]);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$raw, 'test-secret');

        $this->callWebhook($raw, $timestamp, $signature, 'event-123')->assertOk();

        $this->assertSame(500, $user->fresh()->credits);
        $this->assertSame('paid', $purchase->fresh()->status->value);
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => 'purchase',
            'amount' => 500,
        ]);

        $this->callWebhook($raw, $timestamp, $signature, 'event-123')->assertOk();

        $this->assertSame(500, $user->fresh()->credits);
        $this->assertDatabaseCount('textify_webhook_events', 1);
    }

    public function test_canceled_webhook_marks_the_purchase_canceled_without_crediting(): void
    {
        config()->set('services.textify.webhook_secret', 'test-secret');

        $user = User::factory()->create();
        $user->forceFill(['credits' => 0])->save();

        $purchase = SmsPurchase::factory()->for($user)->create([
            'provider_purchase_id' => 'purchase-cxl',
            'quantity' => 500,
            'status' => 'pending',
        ]);

        $raw = json_encode([
            'entity' => 'purchases',
            'id' => 'purchase-cxl',
            'status' => 'canceled',
            'event_id' => 'event-cxl',
        ]);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$raw, 'test-secret');

        $this->callWebhook($raw, $timestamp, $signature, 'event-cxl')->assertOk();

        $this->assertSame(0, $user->fresh()->credits);
        $this->assertDatabaseHas('sms_purchases', [
            'id' => $purchase->id,
            'status' => 'canceled',
        ]);
    }

    public function test_rejects_an_invalid_signature(): void
    {
        config()->set('services.textify.webhook_secret', 'test-secret');

        $raw = json_encode(['entity' => 'purchases', 'id' => 'purchase-123', 'status' => 'paid']);

        $this->callWebhook($raw, (string) time(), 'bad-signature', 'event-456')->assertForbidden();

        $this->assertDatabaseCount('textify_webhook_events', 0);
    }

    public function test_webhook_does_not_start_a_browser_session(): void
    {
        config()->set('services.textify.webhook_secret', 'test-secret');

        $raw = json_encode(['entity' => 'purchases', 'id' => 'unknown', 'status' => 'paid', 'event_id' => 'event-cookie']);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$raw, 'test-secret');

        $this->callWebhook($raw, $timestamp, $signature, 'event-cookie')
            ->assertCookieMissing(config('session.cookie'))
            ->assertCookieMissing('XSRF-TOKEN');
    }
}
