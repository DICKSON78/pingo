<?php

namespace Database\Seeders;

use App\Models\Template;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed demo message templates.
     */
    public function run(): void
    {
        $user = User::where('email', 'demo@pingo.app')->firstOrFail();

        Template::factory()->count(3)->for($user)->create();
    }
}
