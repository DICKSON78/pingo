<?php

namespace Database\Factories;

use App\Models\OtpRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OtpRequest> */
class OtpRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'phone_number' => fake()->numerify('07########'),
            'channel' => 'sms',
            'status' => 'sent',
        ];
    }
}
