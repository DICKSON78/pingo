<?php

namespace App\Actions;

use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\NewAccessToken;

final class RotateApiToken
{
    /**
     * Issue a replacement token with the same name, scopes and lifetime, and let the old one keep
     * working for a grace period so integrations can switch over without downtime.
     */
    public function handle(User $user, PersonalAccessToken $token): NewAccessToken
    {
        return DB::transaction(function () use ($user, $token): NewAccessToken {
            $graceEndsAt = now()->addHours(max(0, (int) config('sanctum.rotation_grace_hours', 24)));

            $newExpiresAt = $token->expires_at !== null
                ? now()->add($token->created_at->diff($token->expires_at))
                : null;

            $replacement = $user->createToken($token->name, $token->abilities, $newExpiresAt);

            $token->forceFill([
                'rotated_at' => now(),
                'expires_at' => $token->expires_at !== null && $token->expires_at->lt($graceEndsAt)
                    ? $token->expires_at
                    : $graceEndsAt,
            ])->save();

            return $replacement;
        });
    }
}
