<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->ensureWarehousesForLegacyCodes();

        Schema::table('inventory_stocks', function (Blueprint $table): void {
            $table->foreignId('warehouse_id')
                ->nullable()
                ->after('product_id')
                ->constrained()
                ->nullOnDelete();
        });

        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->foreignId('warehouse_id')
                ->nullable()
                ->after('product_id')
                ->constrained()
                ->nullOnDelete();
        });

        foreach (DB::table('warehouses')->pluck('code', 'id') as $id => $code) {
            DB::table('inventory_stocks')
                ->where('warehouse', $code)
                ->update(['warehouse_id' => $id]);

            DB::table('inventory_movements')
                ->where('warehouse', $code)
                ->update(['warehouse_id' => $id]);
        }

        Schema::table('inventory_stocks', function (Blueprint $table): void {
            $table->dropUnique(['product_id', 'warehouse']);
            $table->dropColumn('warehouse');
            $table->unique(['product_id', 'warehouse_id']);
        });

        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->dropColumn('warehouse');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_stocks', function (Blueprint $table): void {
            $table->string('warehouse')->default('matriz')->after('product_id');
        });

        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->string('warehouse')->default('matriz')->after('product_id');
        });

        foreach (DB::table('warehouses')->pluck('code', 'id') as $id => $code) {
            DB::table('inventory_stocks')
                ->where('warehouse_id', $id)
                ->update(['warehouse' => $code]);

            DB::table('inventory_movements')
                ->where('warehouse_id', $id)
                ->update(['warehouse' => $code]);
        }

        Schema::table('inventory_stocks', function (Blueprint $table): void {
            $table->dropUnique(['product_id', 'warehouse_id']);
            $table->dropConstrainedForeignId('warehouse_id');
            $table->unique(['product_id', 'warehouse']);
        });

        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('warehouse_id');
        });
    }

    private function ensureWarehousesForLegacyCodes(): void
    {
        $codes = DB::table('inventory_stocks')->distinct()->pluck('warehouse')
            ->merge(DB::table('inventory_movements')->distinct()->pluck('warehouse'))
            ->filter()
            ->unique();

        $now = now();

        foreach ($codes as $code) {
            if (DB::table('warehouses')->where('code', $code)->exists()) {
                continue;
            }

            DB::table('warehouses')->insert([
                'name' => ucfirst((string) $code),
                'code' => (string) $code,
                'type' => 'almacen',
                'address' => null,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
