<?php

namespace App\Jobs;

use App\Actions\ApplyMessageStatus;
use App\Actions\ApplyVoiceOtpResult;
use App\Actions\SettleVoiceCallout;
use App\Models\TextifyWebhookEvent;
use App\Models\VoiceCallout;
use App\Models\VoiceOtp;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Processes a stored provider webhook after the provider has been answered.
 *
 * A delivery report that arrives before its message can be matched is parked: the job
 * tries again shortly, and RetryProviderEvents picks up anything still waiting, so no
 * report is dropped.
 */
final class ProcessProviderEvent implements ShouldQueue
{
    use Queueable;

    /**
     * Quick retries for reports that arrive before their message is matched.
     */
    private const QUICK_RETRIES = 5;

    public int $tries = 6;

    public function __construct(public readonly int $eventId) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 60, 120, 300, 600];
    }

    public function handle(ApplyMessageStatus $applyMessageStatus, SettleVoiceCallout $settleVoiceCallout, ApplyVoiceOtpResult $applyVoiceOtpResult): void
    {
        $event = TextifyWebhookEvent::find($this->eventId);

        if ($event === null || $event->processed_at !== null) {
            return;
        }

        $payload = $event->payload ?? [];
        $event->increment('attempts');

        $handled = match ($event->entity) {
            'messages' => $applyMessageStatus->handle($payload),
            'voice-callouts' => $this->applyCalloutEvent($payload, $settleVoiceCallout),
            'voice-otp' => $this->applyVoiceOtpEvent($payload, $applyVoiceOtpResult),
            default => true,
        };

        if ($handled) {
            $event->update(['processed_at' => now()]);

            return;
        }

        if ($this->attempts() <= self::QUICK_RETRIES) {
            $this->release($this->backoff()[$this->attempts() - 1] ?? 600);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyCalloutEvent(array $payload, SettleVoiceCallout $settleVoiceCallout): bool
    {
        $callout = VoiceCallout::query()
            ->where(fn ($query) => $query
                ->where('callout_id', (string) ($payload['id'] ?? ''))
                ->orWhere('reference', (string) ($payload['reference'] ?? '')))
            ->first();

        if ($callout === null) {
            return true;
        }

        $status = strtoupper((string) ($payload['status'] ?? $callout->status));
        $callout->update(['status' => $status]);

        if (in_array($status, SettleVoiceCallout::FINAL_STATUSES, true)) {
            $settleVoiceCallout->handle($callout);
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyVoiceOtpEvent(array $payload, ApplyVoiceOtpResult $applyVoiceOtpResult): bool
    {
        $voiceOtp = VoiceOtp::where('call_id', (string) ($payload['id'] ?? $payload['call_id'] ?? ''))->first();

        if ($voiceOtp !== null) {
            $applyVoiceOtpResult->handle($voiceOtp, [...$payload, 'finished' => true]);
        }

        return true;
    }
}
