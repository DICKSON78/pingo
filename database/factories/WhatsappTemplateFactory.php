<?php

namespace Database\Factories;

use App\Models\WhatsappTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WhatsappTemplate> */
class WhatsappTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->word(),
            'template_id' => fake()->unique()->uuid(),
            'preview' => fake()->sentence(6),
            'params_count' => 1,
            'is_active' => true,
        ];
    }
}
