<?php

namespace Database\Factories;

use App\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unitType = fake()->randomElement(Material::UNIT_TYPES);

        return [
            'item_name' => fake()->word(),
            'unit_type' => $unitType,
            'initial_stock' => fake()->randomFloat(3, 0, 100),
        ];
    }
}
