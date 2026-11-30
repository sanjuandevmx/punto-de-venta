<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'username')) {
            return;
        }

        foreach (DB::table('users')->whereNull('username')->orderBy('id')->get() as $user) {
            $base = Str::lower(Str::slug(Str::before((string) $user->email, '@'))) ?: 'usuario'.$user->id;
            $username = $base;
            $suffix = 2;

            while (DB::table('users')->where('username', $username)->where('id', '!=', $user->id)->exists()) {
                $username = $base.'-'.$suffix++;
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        }
    }

    public function down(): void
    {
        // No reversible data change.
    }
};
