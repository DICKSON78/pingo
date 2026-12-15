<?php

namespace App;

/**
 * What an API token is allowed to do. Tokens created before scopes existed hold "*" and keep full access.
 */
enum ApiTokenScope: string
{
    case SmsSend = 'sms:send';
    case OtpSend = 'otp:send';
    case VoiceSend = 'voice:send';
    case ContactsManage = 'contacts:manage';
    case ReportsRead = 'reports:read';

    /**
     * A short description of what the scope allows, shown when creating a token.
     */
    public function description(): string
    {
        return match ($this) {
            self::SmsSend => 'Send SMS and WhatsApp campaigns',
            self::OtpSend => 'Send and verify one-time passcodes',
            self::VoiceSend => 'Start voice broadcasts',
            self::ContactsManage => 'List and create contacts',
            self::ReportsRead => 'Read campaigns, delivery reports and credit history',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
