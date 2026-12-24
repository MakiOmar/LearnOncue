<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        DB::table('users')->where('role', 'platform_admin')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'school_teacher')->update([
            'role' => 'teacher',
            'approval_status' => 'approved',
        ]);
        DB::table('users')->where('role', 'school_student')->update(['role' => 'student']);
        DB::table('users')->where('role', 'teacher')->whereNull('approval_status')->update(['approval_status' => 'approved']);
    }

    public function down(): void
    {
        // Irreversible role normalization.
    }
};
