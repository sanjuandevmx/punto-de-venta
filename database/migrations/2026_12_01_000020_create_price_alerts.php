<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_alert_settings', function (Blueprint $table): void {
            $table->id();
            $table->decimal('increase_alert_percent', 8, 4)->default(10);
            $table->timestamps();
        });

        Schema::create('price_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_item_id')->unique()->constrained('purchase_items')->cascadeOnDelete();
            $table->string('product_name_snapshot', 255);
            $table->string('supplier_name_snapshot', 255);
            $table->decimal('previous_cost', 16, 4);
            $table->decimal('new_cost', 16, 4);
            $table->decimal('variation_percent', 12, 4);
            $table->date('purchase_date');
            $table->string('status', 20)->default('new');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_alerts');
        Schema::dropIfExists('price_alert_settings');
    }
};
