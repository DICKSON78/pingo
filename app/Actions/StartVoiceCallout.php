<?php

namespace App\Actions;

use App\CreditTransactionType;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\TextifyException;
use App\Models\User;
use App\Models\VoiceCallout;
use App\Services\Billing\Pricing;
use App\Services\CreditService;
use App\Services\Textify\TextifyClient;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Starts a voice call-out. Calls cannot be priced up front, so the customer's credits for
 * the longest likely call per person are held first; SettleVoiceCallout charges what each
 * answered call really used and returns the rest once the call-out ends.
 */
final class StartVoiceCallout
{
    public function __construct(
        private readonly TextifyClient $client,
        private readonly CreditService $creditService,
        private readonly Pricing $pricing,
    ) {}

    /**
     * @param  array<int, array{to: string, vars?: array<string, string>}>  $recipients
     *
     * @throws InsufficientCreditsException
     * @throws TextifyException
     */
    public function handle(User $user, string $name, string $language, string $message, array $recipients, string $referencePrefix = 'pingo'): VoiceCallout
    {
        $recipients = collect($recipients)
            ->map(fn (array $recipient): array => [...$recipient, 'to' => PhoneNumber::normalize($recipient['to']) ?? $recipient['to']])
            ->unique('to')
            ->values()
            ->all();

        $longestVarsLength = collect($recipients)->max(fn (array $recipient): int => array_sum(array_map('mb_strlen', $recipient['vars'] ?? []))) ?? 0;
        $reservePerRecipient = $this->pricing->voiceCallReservePerRecipient($message.str_repeat(' ', (int) $longestVarsLength));
        $creditsReserved = $reservePerRecipient * count($recipients);
        $reference = $referencePrefix.'-'.Str::uuid();

        $callout = DB::transaction(function () use ($user, $name, $language, $message, $recipients, $creditsReserved, $reference): VoiceCallout {
            $callout = $user->voiceCallouts()->create([
                'name' => $name,
                'language' => $language,
                'message' => $message,
                'reference' => $reference,
                'status' => 'STARTING',
                'total' => count($recipients),
                'credits_reserved' => $creditsReserved,
            ]);

            if ($creditsReserved > 0) {
                $this->creditService->debit($user, $creditsReserved, CreditTransactionType::VoiceCall, "Credits held for voice call-out #{$callout->id} to ".count($recipients).' people', "voice-call:{$callout->id}");
            }

            return $callout;
        });

        try {
            $result = $this->client->voiceSend([
                'name' => $name,
                'language' => $language,
                'reference' => $reference,
                'message' => $message,
                'offer_opt_out' => true,
                'recipients' => $recipients,
            ]);
        } catch (TextifyException $exception) {
            if ($exception->errorCode === 'callout_unknown') {
                Log::warning('[Voice] Call-out start unconfirmed; credits stay held until it settles.', ['callout' => $callout->id]);
                $callout->update(['status' => 'UNKNOWN']);

                throw $exception;
            }

            $this->releaseHeld($callout, $creditsReserved, 'refund:voice-call:'.$callout->id, 'that the provider did not start');
            $callout->update(['status' => 'FAILED', 'credits_reserved' => 0, 'credits_charged' => 0, 'settled_at' => now()]);

            throw $exception;
        }

        $callOut = $result['call_out'] ?? [];
        $added = (int) ($result['added'] ?? count($recipients));
        $skippedCredits = max(0, count($recipients) - $added) * $reservePerRecipient;

        if ($skippedCredits > 0) {
            $this->releaseHeld($callout, $skippedCredits, "refund:voice-call-skipped:{$callout->id}", 'for people the provider could not call');
        }

        $callout->update([
            'callout_id' => $callOut['id'] ?? null,
            'status' => $callOut['status'] ?? 'RUNNING',
            'total' => $callOut['total'] ?? $added,
            'reserved' => $callOut['reserved'] ?? 0,
            'credits_reserved' => $creditsReserved - $skippedCredits,
        ]);

        return $callout;
    }

    private function releaseHeld(VoiceCallout $callout, int $credits, string $idempotencyKey, string $reason): void
    {
        if ($credits <= 0) {
            return;
        }

        $this->creditService->credit($callout->user()->firstOrFail(), $credits, CreditTransactionType::Refund, "Refund for voice call-out #{$callout->id} {$reason}", $idempotencyKey);
    }
}
