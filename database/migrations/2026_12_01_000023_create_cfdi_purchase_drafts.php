<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cfdi_purchase_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('draft');
            $table->json('original_payload');
            $table->json('edited_payload');
            $table->string('original_xml_path');
            $table->string('original_xml_hash', 64);
            $table->string('filename', 255);
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('cfdi_uuid', 50)->nullable();
            $table->string('cfdi_series', 50)->nullable();
            $table->string('cfdi_folio', 50)->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'user_id']);
            $table->index('cfdi_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cfdi_purchase_drafts');
    }
};
