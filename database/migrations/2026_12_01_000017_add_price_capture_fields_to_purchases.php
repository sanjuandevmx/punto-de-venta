<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->decimal('original_unit_price', 16, 4)->nullable()->after('unit_cost');
            $table->decimal('discount_amount', 16, 4)->default(0)->after('original_unit_price');
            $table->decimal('gross_amount', 16, 4)->nullable()->after('tax_amount');
            $table->string('currency', 3)->nullable()->after('gross_amount');
        });

        Schema::table('purchases', function (Blueprint $table): void {
            $table->string('currency', 3)->default('MXN')->after('total');
            $table->decimal('exchange_rate', 12, 6)->default(1)->after('currency');
            $table->string('status', 20)->default('VIGENTE')->after('notes');
            $table->timestamp('cancelled_at')->nullable()->after('status');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 500)->nullable()->after('cancelled_by');
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['currency', 'exchange_rate', 'status', 'cancelled_at', 'cancellation_reason']);
        });

        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->dropColumn(['original_unit_price', 'discount_amount', 'gross_amount', 'currency']);
        });
    }
};
