<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_cfdi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->string('version', 10);
            $table->string('series', 50)->nullable();
            $table->string('folio', 50)->nullable();
            $table->string('uuid', 50);
            $table->timestamp('issue_date')->nullable();
            $table->timestamp('certification_date')->nullable();
            $table->string('currency', 3);
            $table->decimal('exchange_rate', 12, 6)->default(1);
            $table->decimal('subtotal', 16, 4);
            $table->decimal('discount', 16, 4)->default(0);
            $table->decimal('taxes_transferred', 16, 4)->default(0);
            $table->decimal('taxes_withheld', 16, 4)->default(0);
            $table->decimal('original_total', 16, 4);
            $table->string('type', 5);
            $table->string('payment_method', 10)->nullable();
            $table->string('payment_form', 10)->nullable();
            $table->string('expedition_place', 10)->nullable();
            $table->string('emitter_rfc', 15);
            $table->string('emitter_name', 255)->nullable();
            $table->string('emitter_tax_regime', 10)->nullable();
            $table->string('emitter_postal_code', 10)->nullable();
            $table->string('receiver_rfc', 15)->nullable();
            $table->string('receiver_name', 255)->nullable();
            $table->string('receiver_tax_regime', 10)->nullable();
            $table->string('receiver_postal_code', 10)->nullable();
            $table->string('cfdi_use', 10)->nullable();
            $table->json('original_payload');
            $table->json('edited_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_cfdi');
    }
};
