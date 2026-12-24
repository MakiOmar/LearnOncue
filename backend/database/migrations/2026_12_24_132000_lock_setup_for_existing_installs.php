<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_settings') || ! Schema::hasTable('users')) {
            return;
        }

        $hasAdmin = DB::table('users')->whereIn('role', ['admin', 'platform_admin'])->exists();
        if (! $hasAdmin) {
            return;
        }

        $existing = DB::table('site_settings')->where('key', 'install_completed_at')->first();
        if ($existing && filled($existing->value)) {
            return;
        }

        DB::table('site_settings')->updateOrInsert(
            ['key' => 'install_completed_at'],
            [
                'value' => now()->toIso8601String(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        // Keep the install lock.
    }
};
