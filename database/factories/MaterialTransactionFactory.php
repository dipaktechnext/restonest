<?php

namespace Database\Factories;

use App\Models\Material;
use App\Models\MaterialTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialTransaction>
 */
class MaterialTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $itemName = fake()->word();
        $unitType = fake()->randomElement(Material::UNIT_TYPES);

        return [
            'material_id' => Material::factory()->state([
                'item_name' => $itemName,
                'unit_type' => $unitType,
            ]),
            'transaction_type' => MaterialTransaction::TYPE_STOCK_IN,
            'transaction_mode' => MaterialTransaction::MODE_MANUAL,
            'item_name' => $itemName,
            'unit_type' => $unitType,
            'quantity' => fake()->randomFloat(3, 0.001, 100),
            'transaction_date' => now()->toDateString(),
            'note' => null,
        ];
    }
}
