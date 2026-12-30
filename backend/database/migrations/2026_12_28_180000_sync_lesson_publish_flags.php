<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lessons') || ! Schema::hasColumn('lessons', 'is_published')) {
            return;
        }

        DB::table('lessons')
            ->where('is_published', true)
            ->where('status', '!=', 'published')
            ->update([
                'status' => 'published',
                'published_at' => DB::raw('COALESCE(published_at, updated_at, created_at)'),
            ]);

        DB::table('lessons')
            ->where('status', 'published')
            ->whereNull('published_at')
            ->update([
                'published_at' => DB::raw('COALESCE(updated_at, created_at)'),
                'is_published' => true,
            ]);

        DB::table('lessons')
            ->where('status', 'published')
            ->update(['is_published' => true]);

        DB::table('lessons')
            ->where('status', '!=', 'published')
            ->update(['is_published' => false]);
    }

    public function down(): void
    {
        throw new RuntimeException('Lesson publish flags cannot be split back into the previous unsynchronized state.');
    }
};
