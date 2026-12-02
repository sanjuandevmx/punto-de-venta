<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_purchase_price_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('supplier_id')->constrained();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_item_id')->nullable()->unique()->constrained('purchase_items')->nullOnDelete();
            $table->string('invoice_number', 50);
            $table->string('product_name_snapshot', 255);
            $table->string('product_sku_snapshot', 50)->nullable();
            $table->string('supplier_name_snapshot', 255);
            $table->date('purchase_date');
            $table->decimal('quantity', 16, 4);
            $table->string('unit_of_measure', 20);
            $table->decimal('original_unit_price', 16, 4);
            $table->decimal('discount_amount', 16, 4)->default(0);
            $table->decimal('discount_per_unit', 16, 4)->default(0);
            $table->decimal('net_unit_cost', 16, 4);
            $table->decimal('tax_rate', 8, 4)->default(0);
            $table->decimal('tax_amount', 16, 4)->default(0);
            $table->decimal('gross_unit_cost', 16, 4);
            $table->string('currency', 3);
            $table->decimal('exchange_rate', 12, 6)->default(1);
            $table->decimal('base_quantity', 16, 4)->nullable();
            $table->string('base_unit', 20)->nullable();
            $table->decimal('unit_conversion_factor', 16, 6)->nullable();
            $table->decimal('normalized_net_unit_cost', 16, 4)->nullable();
            $table->decimal('normalized_gross_unit_cost', 16, 4)->nullable();
            $table->boolean('conversion_available')->default(true);
            $table->string('status', 20)->default('VIGENTE');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 50)->default('purchase');
            $table->timestamps();

            $table->index('product_id');
            $table->index('supplier_id');
            $table->index('purchase_date');
            $table->index('purchase_id');
            $table->index('status');
            $table->index(['product_id', 'purchase_date']);
            $table->index(['product_id', 'supplier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_purchase_price_history');
    }
};
