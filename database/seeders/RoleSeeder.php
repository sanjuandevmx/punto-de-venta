<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the initial roles and their module permissions.
     */
    public function run(): void
    {
        Role::ensureDefaults();
    }
}
