<?php

namespace App\Services\Messaging;

use App\RecipientStatus;

/**
 * Turns the provider's delivery statuses into Pingo's statuses and plain-language reasons
 * customers can act on, instead of raw provider codes.
 */
final class DeliveryErrors
{
    /**
     * @var array<string, array{status: RecipientStatus, description: string|null}>
     */
    private const PROVIDER_STATUSES = [
        'sent' => ['status' => RecipientStatus::Sent, 'description' => null],
        'delivered' => ['status' => RecipientStatus::Delivered, 'description' => null],
        'read' => ['status' => RecipientStatus::Delivered, 'description' => null],
        'undelivered' => ['status' => RecipientStatus::Undelivered, 'description' => 'The phone could not be reached, for example because it was switched off or out of coverage.'],
        'expired' => ['status' => RecipientStatus::Undelivered, 'description' => 'No delivery report arrived in time, usually because the phone stayed unreachable.'],
        'failed' => ['status' => RecipientStatus::Failed, 'description' => 'The network could not deliver this message.'],
        'operator_rejected' => ['status' => RecipientStatus::Failed, 'description' => 'The mobile network refused this message. Sending it again will not help.'],
    ];

    private const UNKNOWN_DESCRIPTION = 'The network reported a problem delivering this message.';

    /**
     * The Pingo status for a provider status, or null when it says nothing new (still sending, unknown).
     */
    public static function statusFor(string $providerStatus): ?RecipientStatus
    {
        return self::PROVIDER_STATUSES[strtolower($providerStatus)]['status'] ?? null;
    }

    /**
     * A customer-facing reason for a failed or undelivered message.
     */
    public static function describe(string $providerStatus, ?string $providerReason = null): ?string
    {
        $status = self::statusFor($providerStatus);

        if ($status === null || ! in_array($status, [RecipientStatus::Failed, RecipientStatus::Undelivered], true)) {
            return null;
        }

        $description = self::PROVIDER_STATUSES[strtolower($providerStatus)]['description'] ?? self::UNKNOWN_DESCRIPTION;

        return filled($providerReason) ? $description.' Network reason: '.$providerReason.'.' : $description;
    }
}
