<?php

namespace App\Http\Controllers;

use App\Actions\AllowedSenderNames;
use App\Actions\ConfirmSmsPurchase;
use App\Jobs\ProcessProviderEvent;
use App\Models\SmsPurchase;
use App\Models\TextifyWebhookEvent;
use App\PurchaseStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TextifyWebhookController extends Controller
{
    /**
     * Event types processed on the queue after the provider has been answered.
     */
    private const QUEUED_ENTITIES = ['messages', 'voice-callouts', 'voice-otp'];

    /**
     * Handle a signed Textify callback: purchases, sender names, delivery reports and voice events.
     */
    public function purchase(Request $request): JsonResponse
    {
        $raw = $request->getContent();

        if (! $this->hasValidSignature($request, $raw)) {
            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $payload = json_decode($raw, true);

        if (! is_array($payload)) {
            return response()->json(['ok' => true]);
        }

        $entity = (string) ($payload['entity'] ?? 'unknown');

        // Older provider accounts send no event id; then a hash of the event's content is the duplicate check.
        $eventId = (string) ($request->header('X-Textify-Event-Id') ?: ($payload['event_id'] ?? ''));
        $eventId = $eventId !== '' ? $eventId : 'hash:'.hash('sha256', $entity.'|'.($payload['id'] ?? '').'|'.($payload['status'] ?? '').'|'.($payload['created_at'] ?? $request->header('X-Textify-Timestamp', '')));

        $event = TextifyWebhookEvent::firstOrCreate(
            ['event_id' => mb_substr($eventId, 0, 255)],
            ['entity' => $entity, 'payload' => $payload],
        );

        if (! $event->wasRecentlyCreated) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        // Delivery reports and voice events can need provider lookups: answer at once and process on the queue.
        if (in_array($entity, self::QUEUED_ENTITIES, true)) {
            ProcessProviderEvent::dispatch($event->id);

            return response()->json(['ok' => true]);
        }

        if ($entity === 'purchases') {
            $providerPurchaseId = trim((string) ($payload['id'] ?? ''));

            // An event without an id must never match some other user's purchase.
            $purchase = $providerPurchaseId === ''
                ? null
                : SmsPurchase::where('provider_purchase_id', $providerPurchaseId)->first();

            if ($purchase !== null && ($payload['status'] ?? null) === 'paid') {
                app(ConfirmSmsPurchase::class)->handle($purchase);
            }

            if ($purchase !== null
                && $purchase->status === PurchaseStatus::Pending
                && in_array($payload['status'] ?? null, ['canceled', 'cancelled'], true)) {
                $purchase->update([
                    'status' => PurchaseStatus::Canceled,
                    'failure_reason' => 'Payment canceled at the provider.',
                ]);
            }
        }

        if ($entity === 'sender-names') {
            Cache::forget(AllowedSenderNames::CACHE_KEY);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Verify the HMAC-SHA256 signature sent by Textify.
     */
    private function hasValidSignature(Request $request, string $raw): bool
    {
        $secret = config('services.textify.webhook_secret');

        if (! filled($secret)) {
            return false;
        }

        $timestamp = (string) $request->header('X-Textify-Timestamp', '');
        $signature = preg_replace('/^v1=/', '', (string) $request->header('X-Textify-Signature', ''));

        if ($timestamp === '' || ! $signature || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$raw, $secret);

        return hash_equals($expected, $signature);
    }
}
