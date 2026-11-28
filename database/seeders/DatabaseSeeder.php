<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()
            ->create([
                'name' => 'Pingo Admin',
                'email' => 'admin@pingo.app',
            ])
            ->forceFill(['is_admin' => true])
            ->save();

        User::factory()->create([
            'name' => 'Demo Customer',
            'email' => 'demo@pingo.app',
        ]);

        $this->call([
            ContactSeeder::class,
            ContactListSeeder::class,
            TemplateSeeder::class,
            MessageSeeder::class,
            MessageRecipientSeeder::class,
            CreditTransactionSeeder::class,
            SmsPackageSeeder::class,
            SmsPricingTierSeeder::class,
            BusinessCapitalSeeder::class,
        ]);
    }
}
