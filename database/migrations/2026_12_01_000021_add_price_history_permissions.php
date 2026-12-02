<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Role::ensureDefaults();

        $grants = [
            'gerente' => ['prices.view', 'prices.export', 'prices.configure'],
            'almacen' => ['prices.view', 'prices.export'],
        ];

        $now = now();

        foreach ($grants as $slug => $permissions) {
            $roleId = DB::table('roles')->where('slug', $slug)->value('id');

            if (! $roleId) {
                continue;
            }

            foreach ($permissions as $permission) {
                if (DB::table('role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission', $permission)
                    ->exists()) {
                    continue;
                }

                DB::table('role_permissions')->insert([
                    'role_id' => $roleId,
                    'permission' => $permission,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission', 'like', 'prices.%')->delete();
    }
};
