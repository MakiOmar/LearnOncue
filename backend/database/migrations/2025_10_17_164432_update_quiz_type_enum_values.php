<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Fresh installs create quizzes later with the expanded enum already in place.
        if (!Schema::hasTable('quizzes')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE quizzes MODIFY COLUMN type ENUM('lesson', 'course', 'final_exam', 'practice', 'graded', 'survey', 'assessment') NOT NULL DEFAULT 'practice'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE quizzes MODIFY COLUMN type ENUM('lesson', 'course', 'final_exam') NOT NULL DEFAULT 'lesson'");
    }
};
