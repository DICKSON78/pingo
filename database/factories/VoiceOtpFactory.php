<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\VoiceOtp;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VoiceOtp> */
class VoiceOtpFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'phone_number' => fake()->numerify('07########'),
            'language' => 'sw',
            'status' => 'CALLING',
        ];
    }
}
