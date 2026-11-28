<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\VoiceCallout;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VoiceCallout> */
class VoiceCalloutFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->word(),
            'language' => 'sw',
            'message' => fake()->sentence(8),
            'reference' => fake()->unique()->uuid(),
            'status' => 'draft',
        ];
    }
}
