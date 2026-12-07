<?php

namespace Database\Seeders;

use App\Models\MenuAddon;
use Illuminate\Database\Seeder;

class MenuAddonSeeder extends Seeder
{
    public function run(): void
    {
        MenuAddon::factory()->count(3)->create();
    }
}
