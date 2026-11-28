<?php

namespace Database\Factories;

use App\Models\Message;
use App\Models\MessageRecipient;
use App\RecipientStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageRecipient>
 */
class MessageRecipientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'message_id' => Message::factory(),
            'contact_id' => null,
            'phone_number' => fake()->numerify('+255#########'),
            'status' => RecipientStatus::Sent,
            'gateway_message_id' => fake()->uuid(),
            'sent_at' => now(),
        ];
    }
}
