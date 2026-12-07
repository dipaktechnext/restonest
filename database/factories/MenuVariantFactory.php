<?php

namespace Database\Factories;

use App\Models\MenuItem;
use App\Models\MenuVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuVariant>
 */
class MenuVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'menu_id' => MenuItem::factory(),
            'name' => fake()->words(2, true),
            'price' => fake()->randomFloat(2, 1, 100),
            'is_active' => true,
        ];
    }
}
