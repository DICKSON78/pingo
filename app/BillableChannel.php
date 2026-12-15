<?php

namespace App;

/**
 * Everything a customer can be charged credits for. Rates live in the channel_rates table.
 */
enum BillableChannel: string
{
    case Sms = 'sms';
    case Whatsapp = 'whatsapp';
    case Otp = 'otp';
    case VoiceOtp = 'voice_otp';
    case VoiceCall = 'voice_call';

    public function label(): string
    {
        return match ($this) {
            self::Sms => 'SMS',
            self::Whatsapp => 'WhatsApp template',
            self::Otp => 'OTP (SMS or WhatsApp)',
            self::VoiceOtp => 'Voice OTP',
            self::VoiceCall => 'Voice call-out',
        };
    }

    /**
     * What one unit of the rate buys.
     */
    public function unitDescription(int $unitSeconds): string
    {
        return match ($this) {
            self::Sms => 'per SMS part, per recipient',
            self::Whatsapp => 'per recipient',
            self::Otp => 'per passcode sent',
            self::VoiceOtp => 'per call',
            self::VoiceCall => "per started {$unitSeconds} seconds of an answered call",
        };
    }
}
