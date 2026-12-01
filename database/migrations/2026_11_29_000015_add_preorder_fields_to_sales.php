<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->foreignId('pre_order_id')->nullable()->unique()->after('folio')->constrained('pre_orders')->nullOnDelete();
            $table->decimal('taxes', 12, 2)->default(0)->after('subtotal');
        });

        Schema::table('sale_items', function (Blueprint $table): void {
            $table->decimal('tax_rate', 5, 2)->default(0)->after('quantity');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('tax_rate');
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table): void {
            $table->dropColumn(['tax_rate', 'tax_amount']);
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pre_order_id');
            $table->dropColumn('taxes');
        });
    }
};
