<?php

namespace Database\Factories;

use App\Models\SmsPurchase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsPurchase>
 */
class SmsPurchaseFactory extends Factory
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
            'provider_purchase_id' => fake()->uuid(),
            'bundle_name' => 'standard',
            'quantity' => 1000,
            'amount' => 20000,
            'status' => 'paid',
        ];
    }
}
