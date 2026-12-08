<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Admin user ─────────────────────────────
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Super Admin',
                
                'password'   => 'Admin@123',   // 'hashed' cast auto-hash karega
               
            ]
        );

        $this->command->info('✅ Admin created:');
        $this->command->line("   Email    : admin@example.com");
        $this->command->line("   Password : Admin@123");
        $this->command->line("   Role     : {$admin->role}");
        $this->command->line("   Status   : {$admin->status}");
    }
}