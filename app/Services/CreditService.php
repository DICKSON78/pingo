<?php

namespace App\Services;

use App\CreditTransactionType;
use App\Exceptions\InsufficientCreditsException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Performs atomic credit balance changes and records an audit trail.
 */
final class CreditService
{
    /**
     * Deduct credits from a user inside a row lock.
     *
     * @throws InsufficientCreditsException
     */
    public function debit(User $user, int $amount, CreditTransactionType $type, string $description): int
    {
        return DB::transaction(function () use ($user, $amount, $type, $description) {
            $freshUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($freshUser->credits < $amount) {
                throw new InsufficientCreditsException($amount, $freshUser->credits);
            }

            $freshUser->decrement('credits', $amount);

            $freshUser->creditTransactions()->create([
                'type' => $type,
                'amount' => -$amount,
                'balance_after' => $freshUser->credits,
                'description' => $description,
            ]);

            return $freshUser->credits;
        });
    }

    /**
     * Add credits to a user inside a row lock.
     */
    public function credit(User $user, int $amount, CreditTransactionType $type, string $description): int
    {
        return DB::transaction(function () use ($user, $amount, $type, $description) {
            $freshUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $freshUser->increment('credits', $amount);

            $freshUser->creditTransactions()->create([
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $freshUser->credits,
                'description' => $description,
            ]);

            return $freshUser->credits;
        });
    }
}
