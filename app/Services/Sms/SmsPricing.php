<?php

namespace App\Services\Sms;

use App\Models\SmsPricingTier;

final class SmsPricing
{
    /** Minimum spend in TZS. */
    public const MIN_AMOUNT = 1000;

    /**
     * Resolve a TZS budget into a volume tier, quantity and exact total.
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

            $quantity = (int) ceil($amount / $rate);

            if ($quantity >= $tier->min_quantity && ($tier->max_quantity === null || $quantity <= $tier->max_quantity)) {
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
