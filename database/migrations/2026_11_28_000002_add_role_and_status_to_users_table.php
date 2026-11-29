<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('role_id')
                ->nullable()
                ->after('password')
                ->constrained()
                ->nullOnDelete();

            $table->boolean('active')->default(true)->after('role_id');
            $table->timestamp('last_login_at')->nullable()->after('active');
        });

        // Existing accounts keep full access so the current installation is
        // not locked out after enabling role checks.
        DB::table('users')->update([
            'role_id' => DB::table('roles')->where('slug', 'admin')->value('id'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['role_id']);
            $table->dropColumn(['role_id', 'active', 'last_login_at']);
        });
    }
};
