<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_purchase_price_history', function (Blueprint $table): void {
            $table->string('cfdi_uuid', 50)->nullable()->after('invoice_number');
        });
    }

    public function down(): void
    {
        Schema::table('product_purchase_price_history', function (Blueprint $table): void {
            $table->dropColumn('cfdi_uuid');
        });
    }
};
