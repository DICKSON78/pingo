<?php

namespace App\Actions;

use App\CreditTransactionType;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\TextifyException;
use App\Models\User;
use App\Models\VoiceOtp;
use App\Services\Billing\Pricing;
use App\Services\CreditService;
use App\Services\Textify\TextifyClient;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;

/**
 * Speaks a passcode by phone, charging a flat rate per call that is refunded when the
 * provider refuses the call or reports it was free (for example, nobody answered).
 */
final class SendVoiceOtp
{
    public function __construct(
        private readonly TextifyClient $client,
        private readonly CreditService $creditService,
        private readonly Pricing $pricing,
    ) {}

    /**
     * @throws InsufficientCreditsException
     * @throws TextifyException
     */
    public function handle(User $user, string $to, string $code, string $language): VoiceOtp
    {
        $phoneNumber = PhoneNumber::normalize($to) ?? $to;
        $credits = $this->pricing->voiceOtpCredits();

        $voiceOtp = DB::transaction(function () use ($user, $phoneNumber, $language, $credits): VoiceOtp {
            $voiceOtp = $user->voiceOtps()->create([
                'phone_number' => $phoneNumber,
                'language' => $language,
                'status' => 'STARTING',
                'credits_charged' => $credits,
            ]);

            if ($credits > 0) {
                $this->creditService->debit($user, $credits, CreditTransactionType::VoiceOtp, "Voice OTP call to {$phoneNumber}", "voice-otp:{$voiceOtp->id}");
            }

            return $voiceOtp;
        });

        try {
            $result = $this->client->voiceOtp(['to' => $phoneNumber, 'code' => $code, 'lang' => $language]);
        } catch (TextifyException $exception) {
            $this->refund($voiceOtp, 'the provider did not place');
            $voiceOtp->update(['status' => 'FAILED']);

            throw $exception;
        }

        $voiceOtp->update([
            'call_id' => $result['call_id'] ?? null,
            'status' => $result['status'] ?? 'CALLING',
        ]);

        return $voiceOtp;
    }

    /**
     * Return the call's charge once. Safe to call repeatedly.
     */
    public function refund(VoiceOtp $voiceOtp, string $reason): void
    {
        if ($voiceOtp->credits_charged <= 0 || $voiceOtp->refunded_at !== null) {
            return;
        }

        $this->creditService->credit(
            $voiceOtp->user,
            $voiceOtp->credits_charged,
            CreditTransactionType::Refund,
            "Refund for voice OTP #{$voiceOtp->id} {$reason}",
            "refund:voice-otp:{$voiceOtp->id}",
        );

        $voiceOtp->update(['refunded_at' => now()]);
    }
}
