<?php

namespace Database\Seeders;

use App\Models\MenuVariant;
use Illuminate\Database\Seeder;

class MenuVariantSeeder extends Seeder
{
    public function run(): void
    {
        MenuVariant::factory()->count(3)->create();
    }
}
