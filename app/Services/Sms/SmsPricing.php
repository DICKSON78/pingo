<?php

namespace App\Services\Sms;

use App\Models\SmsPricingTier;

final class SmsPricing
{
    /** Minimum spend in TZS. */
    public const MIN_AMOUNT = 1000;

    /**
     * Resolve a TZS budget into whole SMS at a volume tier's price.
     *
     * The quantity is rounded down and the total is exactly quantity x price, so the
     * mobile-money prompt never asks for more than the customer typed: 1,000 TZS at
     * 30 TZS each is 33 SMS for 990 TZS, never 34 SMS for 1,020 TZS.
     *
     * @return array{quantity: int, rate: float, total: float}|null
     */
    public function forAmount(float $amount): ?array
    {
        if ($amount < self::MIN_AMOUNT) {
            return null;
        }

        $tiers = SmsPricingTier::orderByDesc('min_quantity')->get();

        foreach ($tiers as $tier) {
            $rate = (float) $tier->price_per_sms;

            if ($rate <= 0) {
                continue;
            }

            // A tiny epsilon keeps 2500 / 25 at 100, not 99.999...
            $quantity = (int) floor($amount / $rate + 1e-9);

            if ($quantity >= 1 && $quantity >= $tier->min_quantity && ($tier->max_quantity === null || $quantity <= $tier->max_quantity)) {
                return [
                    'quantity' => $quantity,
                    'rate' => $rate,
                    'total' => round($quantity * $rate, 2),
                ];
            }
        }

        return null;
    }
}
