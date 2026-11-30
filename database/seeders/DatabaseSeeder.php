<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(WarehouseSeeder::class);

        User::firstOrCreate([
            'email' => 'admin@pos.test',
        ], [
            'name' => 'Administrador',
            'username' => 'admin',
            'password' => 'password',
            'role_id' => Role::where('slug', 'admin')->value('id'),
            'email_verified_at' => now(),
            'active' => true,
        ]);

        User::firstOrCreate([
            'email' => 'test@example.com',
        ], [
            'name' => 'Test User',
            'username' => 'testuser',
            'password' => 'password',
            'role_id' => Role::default()->id,
            'email_verified_at' => now(),
        ]);
    }
}
