<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table): void {
            $table->string('cfdi_uuid', 50)->nullable()->unique()->after('folio');
            $table->string('cfdi_version', 10)->nullable()->after('cfdi_uuid');
            $table->string('cfdi_series', 50)->nullable()->after('cfdi_version');
            $table->string('cfdi_folio', 50)->nullable()->after('cfdi_series');
            $table->string('cfdi_original_total', 30)->nullable()->after('cfdi_folio');
            $table->string('xml_file_path')->nullable()->after('cfdi_original_total');
            $table->string('xml_file_hash', 64)->nullable()->after('xml_file_path');
            $table->string('import_source', 30)->default('manual')->after('xml_file_hash');
            $table->foreignId('imported_by')->nullable()->after('import_source')->constrained('users')->nullOnDelete();
            $table->timestamp('imported_at')->nullable()->after('imported_by');
        });

        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->string('original_description', 1000)->nullable()->after('product_id');
            $table->string('sat_product_code', 20)->nullable()->after('original_description');
            $table->string('product_identification', 100)->nullable()->after('sat_product_code');
            $table->string('original_unit', 50)->nullable()->after('product_identification');
            $table->string('sat_unit_code', 20)->nullable()->after('original_unit');
            $table->decimal('original_quantity', 16, 4)->nullable()->after('sat_unit_code');
            $table->decimal('original_unit_value', 16, 4)->nullable()->after('original_quantity');
            $table->decimal('original_amount', 16, 4)->nullable()->after('original_unit_value');
            $table->decimal('original_discount', 16, 4)->nullable()->after('original_amount');
            $table->json('original_tax_breakdown')->nullable()->after('original_discount');
            $table->decimal('commercial_quantity', 16, 4)->nullable()->after('original_tax_breakdown');
            $table->string('inventory_unit', 20)->nullable()->after('commercial_quantity');
            $table->integer('inventory_quantity')->nullable()->after('inventory_unit');
            $table->decimal('conversion_factor', 16, 6)->nullable()->after('inventory_quantity');
            $table->json('original_payload')->nullable()->after('conversion_factor');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->string('sat_product_code', 20)->nullable()->after('barcode');
            $table->string('sat_unit_code', 20)->nullable()->after('sat_product_code');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['sat_product_code', 'sat_unit_code']);
        });

        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->dropColumn([
                'original_description', 'sat_product_code', 'product_identification', 'original_unit',
                'sat_unit_code', 'original_quantity', 'original_unit_value', 'original_amount',
                'original_discount', 'original_tax_breakdown', 'commercial_quantity',
                'inventory_unit', 'inventory_quantity', 'conversion_factor', 'original_payload',
            ]);
        });

        Schema::table('purchases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('imported_by');
            $table->dropColumn([
                'cfdi_uuid', 'cfdi_version', 'cfdi_series', 'cfdi_folio', 'cfdi_original_total',
                'xml_file_path', 'xml_file_hash', 'import_source', 'imported_at',
            ]);
        });
    }
};
