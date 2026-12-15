<?php

namespace App\Actions;

use App\CreditTransactionType;
use App\Models\SmsPurchase;
use App\PurchaseStatus;
use App\Services\CreditService;
use Illuminate\Support\Facades\DB;

final class ConfirmSmsPurchase
{
    public function __construct(private readonly CreditService $creditService) {}

    /**
     * Mark a paid purchase as settled and credit the customer's wallet.
     * Safe to call repeatedly.
     */
    public function handle(SmsPurchase $purchase): bool
    {
        if ($purchase->status === PurchaseStatus::Paid) {
            return true;
        }

        DB::transaction(function () use ($purchase) {
            $fresh = SmsPurchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status === PurchaseStatus::Paid) {
                return;
            }

            // The buyer deleted their account before paying: record the payment, with no wallet to credit.
            if ($fresh->user === null) {
                $fresh->update(['status' => PurchaseStatus::Paid, 'failure_reason' => 'Paid after the account was deleted; no credits were added.']);

                return;
            }

            $fresh->update(['status' => PurchaseStatus::Paid]);

            $this->creditService->credit(
                $fresh->user,
                $fresh->quantity,
                CreditTransactionType::Purchase,
                "SMS package purchase: {$fresh->bundle_name}",
            );
        });

        return true;
    }
}
