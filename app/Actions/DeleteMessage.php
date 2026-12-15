<?php

namespace App\Actions;

use App\CreditTransactionType;
use App\MessageStatus;
use App\Models\Message;
use App\RecipientStatus;
use App\Services\CreditService;
use Illuminate\Support\Facades\DB;

final class DeleteMessage
{
    public function __construct(private readonly CreditService $creditService) {}

    /**
     * Delete a campaign, refunding the credits of recipients that were never sent.
     *
     * Returns how many unsent messages were refunded, or null when the campaign is being
     * sent right now and cannot be deleted.
     */
    public function handle(Message $message): ?int
    {
        return DB::transaction(function () use ($message): ?int {
            $fresh = Message::with('user')->whereKey($message->id)->lockForUpdate()->first();

            if ($fresh === null) {
                return 0;
            }

            if ($fresh->status === MessageStatus::Processing) {
                return null;
            }

            $unsentCount = $fresh->recipients()->where('status', RecipientStatus::Pending->value)->count();

            if ($unsentCount > 0) {
                $this->creditService->credit(
                    $fresh->user,
                    $unsentCount * $fresh->credits_per_recipient,
                    CreditTransactionType::Refund,
                    "Refund for {$unsentCount} unsent message(s) in deleted campaign #{$fresh->id}",
                );
            }

            $fresh->delete();

            return $unsentCount;
        });
    }
}
