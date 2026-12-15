<?php

namespace App\Actions;

use App\CreditTransactionType;
use App\Exceptions\TextifyException;
use App\Models\VoiceCallout;
use App\Services\Billing\Pricing;
use App\Services\CreditService;
use App\Services\Textify\TextifyClient;
use Illuminate\Support\Facades\DB;

/**
 * Charges a finished call-out for what each answered call really lasted and returns the
 * rest of the credits held when it started. The charge never exceeds what was held.
 */
final class SettleVoiceCallout
{
    /**
     * Provider call-out statuses after which nobody else is called.
     */
    public const FINAL_STATUSES = ['COMPLETED', 'STOPPED', 'CANCELLED'];

    /**
     * Never read more result pages than this for one call-out (100,000 people at 1,000 a page).
     */
    private const MAX_RESULT_PAGES = 100;

    public function __construct(
        private readonly TextifyClient $client,
        private readonly CreditService $creditService,
        private readonly Pricing $pricing,
    ) {}

    /**
     * @throws TextifyException
     */
    public function handle(VoiceCallout $callout): void
    {
        if ($callout->settled_at !== null) {
            return;
        }

        $usedCredits = $callout->credits_reserved > 0 && filled($callout->callout_id)
            ? $this->usedCredits((string) $callout->callout_id)
            : 0;

        DB::transaction(function () use ($callout, $usedCredits): void {
            $fresh = VoiceCallout::with('user')->whereKey($callout->id)->lockForUpdate()->firstOrFail();

            if ($fresh->settled_at !== null) {
                return;
            }

            $charged = min($usedCredits, $fresh->credits_reserved);
            $refund = $fresh->credits_reserved - $charged;

            if ($refund > 0) {
                $this->creditService->credit(
                    $fresh->user,
                    $refund,
                    CreditTransactionType::Refund,
                    "Unused credits returned for voice call-out #{$fresh->id} ({$charged} used)",
                    "settle:voice-call:{$fresh->id}",
                );
            }

            $fresh->update(['credits_charged' => $charged, 'settled_at' => now()]);
        });
    }

    /**
     * Credits for every answered call, from the provider's per-person results.
     *
     * @throws TextifyException
     */
    private function usedCredits(string $calloutId): int
    {
        $credits = 0;
        $page = 1;

        do {
            $results = $this->client->voiceCalloutRecipientsPage($calloutId, $page);

            foreach ($results['data'] ?? [] as $recipient) {
                $credits += $this->pricing->voiceCallCredits((int) ($recipient['answered_seconds'] ?? 0));
            }

            $hasNextPage = (bool) ($results['has_next_page'] ?? false);
            $page++;
        } while ($hasNextPage && $page <= self::MAX_RESULT_PAGES);

        return $credits;
    }
}
