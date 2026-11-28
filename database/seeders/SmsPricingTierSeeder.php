<?php

namespace Database\Seeders;

use App\Models\SmsPricingTier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SmsPricingTierSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the owner's volume-based SMS pricing.
     */
    public function run(): void
    {
        foreach ([
            ['min_quantity' => 1, 'max_quantity' => 99, 'price_per_sms' => 30, 'sort_order' => 1],
            ['min_quantity' => 100, 'max_quantity' => 499, 'price_per_sms' => 25, 'sort_order' => 2],
            ['min_quantity' => 500, 'max_quantity' => 999, 'price_per_sms' => 22, 'sort_order' => 3],
            ['min_quantity' => 1000, 'max_quantity' => null, 'price_per_sms' => 18, 'sort_order' => 4],
        ] as $tier) {
            SmsPricingTier::updateOrCreate(
                ['min_quantity' => $tier['min_quantity']],
                $tier,
            );
        }
    }
}
