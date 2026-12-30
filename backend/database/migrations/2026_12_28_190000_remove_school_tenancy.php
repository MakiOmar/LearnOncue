<?php

use App\Support\RoleNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SQLite cannot toggle foreign keys inside a transaction. Rebuilding users
     * drops the users table, and content.teacher_id cascades from users.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        $userCount = Schema::hasTable('users') ? DB::table('users')->count() : 0;
        $contentCount = Schema::hasTable('content') ? DB::table('content')->count() : 0;

        if (Schema::hasTable('users')) {
            RoleNormalizer::run();
        }

        Schema::disableForeignKeyConstraints();

        try {
            if (Schema::hasColumn('users', 'school_id')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('school_id');
                });
            }

            if (Schema::hasColumn('content', 'school_id')) {
                Schema::table('content', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('school_id');
                });
            }

            Schema::dropIfExists('school_translations');
            Schema::dropIfExists('schools');
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        if (Schema::getConnection()->getDriverName() !== 'sqlite' && Schema::hasTable('users')) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student'");
        }

        if (Schema::hasTable('users') && DB::table('users')->count() !== $userCount) {
            throw new \RuntimeException('School migration changed the user row count.');
        }
        if (Schema::hasTable('content') && DB::table('content')->count() !== $contentCount) {
            throw new \RuntimeException('School migration changed the content row count.');
        }
    }

    public function down(): void
    {
        throw new \RuntimeException('School tenancy removal is irreversible. Restore the database from backup.');
    }
};
