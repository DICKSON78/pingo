<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmSmsPurchase;
use App\Models\SmsPurchase;
use App\Models\TextifyWebhookEvent;
use App\PurchaseStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TextifyWebhookController extends Controller
{
    /**
     * Handle a signed Textify purchase status callback.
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
        $eventId = (string) $request->header('X-Textify-Event-Id', '');

        if ($eventId !== '') {
            $event = TextifyWebhookEvent::firstOrCreate([
                'event_id' => $eventId,
                'entity' => $entity,
            ]);

            if (! $event->wasRecentlyCreated) {
                return response()->json(['ok' => true, 'duplicate' => true]);
            }
        }

        if ($entity === 'purchases') {
            $purchase = SmsPurchase::where('provider_purchase_id', (string) ($payload['id'] ?? ''))->first();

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
            Cache::forget('textify.sender_names');
        }

        if ($entity === 'messages') {
            Log::info('[Provider webhook] Message status update', $payload);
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
