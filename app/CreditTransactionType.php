<?php

namespace App;

enum CreditTransactionType: string
{
    case Purchase = 'purchase';
    case SmsSent = 'sms_sent';
    case OtpSent = 'otp_sent';
    case VoiceOtp = 'voice_otp';
    case VoiceCall = 'voice_call';
    case Refund = 'refund';
    case Adjustment = 'adjustment';
}
