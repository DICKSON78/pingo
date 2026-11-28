<?php

namespace Database\Factories;

use App\Models\BusinessCapital;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessCapital>
 */
class BusinessCapitalFactory extends Factory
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
            'amount' => 100000,
            'note' => fake()->sentence(4),
        ];
    }
}
