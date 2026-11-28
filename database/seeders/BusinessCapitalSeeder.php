<?php

namespace Database\Seeders;

use App\Models\BusinessCapital;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BusinessCapitalSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a sample owner contribution.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@pingo.app')->firstOrFail();

        BusinessCapital::create([
            'user_id' => $admin->id,
            'amount' => 200000,
            'note' => 'Initial capital for Textify SMS wallet',
        ]);
    }
}
