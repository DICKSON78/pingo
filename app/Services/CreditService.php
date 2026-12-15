<?php

namespace App\Services;

use App\CreditTransactionType;
use App\Exceptions\InsufficientCreditsException;
use App\Models\CreditTransaction;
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
     * With an idempotency key, the charge is applied at most once: repeating it changes nothing.
     *
     * @throws InsufficientCreditsException
     */
    public function debit(User $user, int $amount, CreditTransactionType $type, string $description, ?string $idempotencyKey = null): int
    {
        return DB::transaction(function () use ($user, $amount, $type, $description, $idempotencyKey) {
            $freshUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($this->alreadyApplied($idempotencyKey)) {
                return $freshUser->credits;
            }

            if ($freshUser->credits < $amount) {
                throw new InsufficientCreditsException($amount, $freshUser->credits);
            }

            $freshUser->decrement('credits', $amount);

            $freshUser->creditTransactions()->create([
                'type' => $type,
                'amount' => -$amount,
                'balance_after' => $freshUser->credits,
                'description' => $description,
                'idempotency_key' => $idempotencyKey,
            ]);

            return $freshUser->credits;
        });
    }

    /**
     * Add credits to a user inside a row lock.
     *
     * With an idempotency key, the credit is applied at most once, so a repeated refund is ignored.
     */
    public function credit(User $user, int $amount, CreditTransactionType $type, string $description, ?string $idempotencyKey = null): int
    {
        return DB::transaction(function () use ($user, $amount, $type, $description, $idempotencyKey) {
            $freshUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($this->alreadyApplied($idempotencyKey)) {
                return $freshUser->credits;
            }

            $freshUser->increment('credits', $amount);

            $freshUser->creditTransactions()->create([
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $freshUser->credits,
                'description' => $description,
                'idempotency_key' => $idempotencyKey,
            ]);

            return $freshUser->credits;
        });
    }

    /**
     * Whether a ledger entry with this key exists. The user row lock serialises writers for
     * that user, and the unique index on the key is the final guard.
     */
    private function alreadyApplied(?string $idempotencyKey): bool
    {
        return $idempotencyKey !== null
            && CreditTransaction::where('idempotency_key', $idempotencyKey)->exists();
    }
}
