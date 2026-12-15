<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    /**
     * How often, in seconds, a token's last-used time is written while it is in use.
     */
    public const LAST_USED_WRITE_INTERVAL_SECONDS = 60;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'rotated_at' => 'datetime',
        ];
    }

    /**
     * Sanctum saves "last used" on every API request; skip the write when it was recorded within the last minute.
     */
    protected static function booted(): void
    {
        static::updating(function (self $token): ?bool {
            $onlyLastUsedChanged = array_keys($token->getDirty()) === ['last_used_at'];
            $previousUse = $token->getOriginal('last_used_at');

            if ($onlyLastUsedChanged
                && $previousUse !== null
                && $previousUse->gt(now()->subSeconds(self::LAST_USED_WRITE_INTERVAL_SECONDS))) {
                return false;
            }

            return null;
        });
    }

    /**
     * Tokens that can still authenticate.
     *
     * @param  Builder<self>  $query
     */
    public function scopeUsable(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * Whether the token can no longer authenticate.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
