<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed demo campaigns.
     */
    public function run(): void
    {
        $user = User::where('email', 'demo@pingo.app')->firstOrFail();

        Message::factory()->count(6)->for($user)->create();
    }
}
