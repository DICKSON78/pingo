<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\VoiceOptOut;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VoiceOptOut>
 */
class VoiceOptOutFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'number' => fake()->numerify('07########'),
        ];
    }
}
