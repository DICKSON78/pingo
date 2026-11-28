<?php

namespace Database\Seeders;

use App\Models\SmsPurchase;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SmsPurchaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a sample purchase for the demo customer.
     */
    public function run(): void
    {
        $user = User::where('email', 'demo@pingo.app')->firstOrFail();

        SmsPurchase::factory()->for($user)->create([
            'quantity' => 500,
            'amount' => 10000,
        ]);
    }
}
