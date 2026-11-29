<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    /**
     * Make sure the central warehouse always exists.
     */
    public function run(): void
    {
        Warehouse::firstOrCreate(
            ['code' => (string) config('pos.warehouse', 'matriz')],
            [
                'name' => 'Matriz',
                'type' => 'matriz',
                'active' => true,
            ],
        );
    }
}
