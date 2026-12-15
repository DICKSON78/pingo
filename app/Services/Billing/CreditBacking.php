<?php

namespace App\Services\Billing;

use App\Exceptions\TextifyException;
use App\Models\User;
use App\Services\Textify\TextifyClient;
use Illuminate\Support\Facades\Cache;

/**
 * Every Pingo credit must be backed by an SMS in the shared provider account. Credits that
 * customers bought belong to them; only the provider balance nobody owns ("unallocated")
 * may be given out by an admin, so no one can ever spend another user's credits.
 */
final class CreditBacking
{
    private const CACHE_KEY = 'textify.balance';

    public function __construct(private readonly TextifyClient $client) {}

    /**
     * SMS left in the provider account, or null when it cannot be read.
     */
    public function providerBalance(bool $fresh = false): ?int
    {
        if (! $this->client->isConfigured()) {
            return null;
        }

        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        try {
            $balance = Cache::remember(self::CACHE_KEY, now()->addMinute(), fn (): array => $this->client->balance());
        } catch (TextifyException) {
            return null;
        }

        return isset($balance['sms_balance']) ? (int) $balance['sms_balance'] : null;
    }

    /**
     * Credits held in all users' Pingo wallets.
     */
    public function allocated(): int
    {
        return (int) User::sum('credits');
    }

    /**
     * Provider SMS that no user owns yet, or null when the provider balance is unknown.
     */
    public function unallocated(bool $fresh = false): ?int
    {
        $providerBalance = $this->providerBalance($fresh);

        return $providerBalance === null ? null : max(0, $providerBalance - $this->allocated());
    }
}
