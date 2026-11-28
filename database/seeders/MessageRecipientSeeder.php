<?php

namespace Database\Seeders;

use App\Models\MessageRecipient;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MessageRecipientSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed delivery records for every demo campaign.
     */
    public function run(): void
    {
        MessageRecipient::factory()->count(3)->create();
    }
}
