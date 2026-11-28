<?php

namespace Database\Factories;

use App\MessageStatus;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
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
            'body' => fake()->sentence(12),
            'status' => MessageStatus::Sent,
            'recipient_count' => 3,
            'sent_count' => 3,
            'failed_count' => 0,
            'credits_used' => 3,
        ];
    }
}
