<?php

namespace Database\Factories;

use App\Models\SmsPricingTier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsPricingTier>
 */
class SmsPricingTierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'min_quantity' => 1,
            'max_quantity' => null,
            'price_per_sms' => 25,
            'sort_order' => 0,
        ];
    }
}
