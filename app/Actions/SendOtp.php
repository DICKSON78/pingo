<?php

namespace App\Actions;

use App\CreditTransactionType;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\OtpDestinationLimitException;
use App\Exceptions\TextifyException;
use App\Models\OtpRequest;
use App\Models\User;
use App\Services\Billing\Pricing;
use App\Services\CreditService;
use App\Services\Textify\TextifyClient;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Sends a one-time passcode: checks the per-number limits, charges the customer, and
 * refunds the charge when the provider refuses the request.
 */
final class SendOtp
{
    public function __construct(
        private readonly TextifyClient $client,
        private readonly CreditService $creditService,
        private readonly Pricing $pricing,
    ) {}

    /**
     * @param  array{phone_number: string, channel?: string, brand_name?: string|null, sender_name?: string|null, email_address?: string|null}  $data
     *
     * @throws OtpDestinationLimitException
     * @throws InsufficientCreditsException
     * @throws TextifyException
     */
    public function handle(User $user, array $data): OtpRequest
    {
        $phoneNumber = PhoneNumber::normalize($data['phone_number']) ?? $data['phone_number'];
        $channel = $data['channel'] ?? 'sms';

        $this->enforceDestinationLimits($user, $phoneNumber);

        $credits = $this->pricing->otpCredits();

        $otpRequest = DB::transaction(function () use ($user, $data, $phoneNumber, $channel, $credits): OtpRequest {
            $otpRequest = $user->otpRequests()->create([
                'phone_number' => $phoneNumber,
                'channel' => $channel,
                'brand_name' => $data['brand_name'] ?? null,
                'sender_name' => $data['sender_name'] ?? null,
                'status' => 'sending',
                'credits_charged' => $credits,
            ]);

            if ($credits > 0) {
                $this->creditService->debit($user, $credits, CreditTransactionType::OtpSent, "OTP to {$phoneNumber}", "otp:{$otpRequest->id}");
            }

            return $otpRequest;
        });

        $payload = array_filter([
            'phone_number' => $phoneNumber,
            'channel' => $channel,
            'brand_name' => $data['brand_name'] ?? null,
            'sender_name' => $data['sender_name'] ?? null,
            'email_address' => $data['email_address'] ?? null,
            'whatsapp_source' => $channel === 'whatsapp' ? 'default' : null,
        ], fn (mixed $value): bool => filled($value));

        try {
            $this->client->sendOtp($payload);
        } catch (TextifyException $exception) {
            if ($credits > 0) {
                $this->creditService->credit($user, $credits, CreditTransactionType::Refund, "Refund for OTP #{$otpRequest->id} the provider did not send", "refund:otp:{$otpRequest->id}");
            }

            $otpRequest->update(['status' => 'failed']);

            throw $exception;
        }

        $otpRequest->update(['status' => 'sent']);

        return $otpRequest;
    }

    /**
     * Cap passcodes per number, so a stolen key or a bot cannot pump SMS to one destination.
     *
     * @throws OtpDestinationLimitException
     */
    private function enforceDestinationLimits(User $user, string $phoneNumber): void
    {
        $limits = [
            "otp-destination:{$user->id}:{$phoneNumber}:10m" => [(int) config('billing.otp_per_destination.per_ten_minutes'), 600],
            "otp-destination:{$user->id}:{$phoneNumber}:day" => [(int) config('billing.otp_per_destination.per_day'), 86400],
        ];

        foreach ($limits as $key => [$maxAttempts, $decaySeconds]) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw new OtpDestinationLimitException(RateLimiter::availableIn($key));
            }
        }

        foreach ($limits as $key => [, $decaySeconds]) {
            RateLimiter::hit($key, $decaySeconds);
        }
    }
}
