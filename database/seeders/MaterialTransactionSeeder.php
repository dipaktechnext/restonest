<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\MaterialTransaction;
use Illuminate\Database\Seeder;

class MaterialTransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Material::query()->each(function (Material $material): void {
            MaterialTransaction::factory()->count(3)->create([
                'material_id' => $material->getKey(),
                'item_name' => $material->item_name,
                'unit_type' => $material->unit_type,
            ]);
        });
    }
}
