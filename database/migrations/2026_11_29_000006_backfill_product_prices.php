<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->where('price', 0)
            ->update(['price' => DB::raw('cost')]);
    }

    public function down(): void
    {
        // No reversible data change: prices may have been edited afterwards.
    }
};
