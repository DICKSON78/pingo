<?php

namespace App\Console\Commands;

use App\Models\Message;
use App\RecipientStatus;
use App\Services\Messaging\CampaignProgress;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('messages:reconcile-unconfirmed')]
#[Description('Refund messages the provider never confirmed and no delivery report has arrived for')]
class ReconcileUnconfirmedRecipients extends Command
{
    /**
     * A batch stuck in sending this long lost its job; it is treated as unconfirmed.
     */
    private const STUCK_SENDING_HOURS = 12;

    /**
     * Unconfirmed messages without a delivery report after this long were never sent.
     * The provider forgets idempotency keys after 48 hours, so this waits longer than that.
     */
    private const UNCONFIRMED_HOURS = 72;

    public function handle(CampaignProgress $progress): int
    {
        $stuck = 0;
        $refunded = 0;

        Message::query()
            ->whereHas('recipients', fn ($query) => $query
                ->where('status', RecipientStatus::Sending->value)
                ->where('updated_at', '<=', now()->subHours(self::STUCK_SENDING_HOURS)))
            ->each(function (Message $message) use ($progress, &$stuck): void {
                $ids = $message->recipients()
                    ->where('status', RecipientStatus::Sending->value)
                    ->where('updated_at', '<=', now()->subHours(self::STUCK_SENDING_HOURS))
                    ->pluck('id')
                    ->all();

                $stuck += $progress->markUnknown($message, $ids, 'Sending was interrupted. It will be checked against delivery reports.');
                $progress->finalizeIfDone($message);
            });

        Message::query()
            ->whereHas('recipients', fn ($query) => $query
                ->where('status', RecipientStatus::Unknown->value)
                ->where('status_updated_at', '<=', now()->subHours(self::UNCONFIRMED_HOURS)))
            ->each(function (Message $message) use ($progress, &$refunded): void {
                $ids = $message->recipients()
                    ->where('status', RecipientStatus::Unknown->value)
                    ->where('status_updated_at', '<=', now()->subHours(self::UNCONFIRMED_HOURS))
                    ->pluck('id')
                    ->all();

                $refunded += $progress->markFailed(
                    $message,
                    $ids,
                    'The provider never confirmed this message, so it was refunded.',
                    'unconfirmed',
                    [RecipientStatus::Unknown],
                );
                $progress->finalizeIfDone($message);
            });

        $this->info("Marked {$stuck} interrupted message(s) unconfirmed and refunded {$refunded} unconfirmed message(s).");

        return self::SUCCESS;
    }
}
