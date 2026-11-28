<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ContactSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed demo contacts.
     */
    public function run(): void
    {
        $user = User::where('email', 'demo@pingo.app')->firstOrFail();

        Contact::factory()->count(25)->for($user)->create();
    }
}
