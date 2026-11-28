<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CreditTransactionSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Credit balances come from real Textify purchases, not seed data.
     */
    public function run(): void
    {
        // Intentionally empty: no fake credits are seeded.
    }
}
