<?php

namespace App\Services\Billing;

use App\BillableChannel;
use App\Models\ChannelRate;
use App\Services\Sms\SmsSegmentCalculator;
use App\Services\Sms\SmsSegments;

/**
 * Works out what each kind of send costs in credits.
 */
final class Pricing
{
    public function __construct(private readonly SmsSegmentCalculator $segmentCalculator) {}

    /**
     * Whether per-part SMS pricing and OTP and voice charges are switched on.
     */
    public function isMetered(): bool
    {
        return (bool) config('billing.metered');
    }

    public function segments(string $body): SmsSegments
    {
        return $this->segmentCalculator->calculate($body);
    }

    /**
     * Credits charged for each recipient of a campaign.
     */
    public function creditsPerRecipient(string $channel, string $body): int
    {
        if (! $this->isMetered()) {
            return (int) config('sms.credits_per_sms');
        }

        if ($channel === 'whatsapp') {
            return ChannelRate::creditsFor(BillableChannel::Whatsapp);
        }

        return max(1, $this->segments($body)->segments) * ChannelRate::creditsFor(BillableChannel::Sms);
    }

    public function otpCredits(): int
    {
        return $this->isMetered() ? ChannelRate::creditsFor(BillableChannel::Otp) : 0;
    }

    public function voiceOtpCredits(): int
    {
        return $this->isMetered() ? ChannelRate::creditsFor(BillableChannel::VoiceOtp) : 0;
    }

    /**
     * Credits held for each person in a call-out: enough for the longest likely call.
     */
    public function voiceCallReservePerRecipient(string $message): int
    {
        if (! $this->isMetered()) {
            return 0;
        }

        $estimatedSeconds = (int) config('billing.voice.overhead_seconds')
            + (int) ceil(mb_strlen($message) / max(1, (int) config('billing.voice.spoken_characters_per_second')));

        // Like the provider, hold whole minutes: calls run longer than any estimate of speech.
        return $this->voiceCallCredits((int) max(60, ceil($estimatedSeconds / 60) * 60));
    }

    /**
     * Credits for one answered call of the given length, charged per started block.
     */
    public function voiceCallCredits(int $answeredSeconds): int
    {
        if (! $this->isMetered() || $answeredSeconds <= 0) {
            return 0;
        }

        $blocks = (int) ceil($answeredSeconds / ChannelRate::unitSecondsFor(BillableChannel::VoiceCall));

        return $blocks * ChannelRate::creditsFor(BillableChannel::VoiceCall);
    }
}
