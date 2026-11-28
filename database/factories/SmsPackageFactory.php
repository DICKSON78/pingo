<?php

namespace Database\Factories;

use App\Models\SmsPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsPackage>
 */
class SmsPackageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'credits' => 500,
            'price' => 9000,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
