<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createCourseTranslations();
        $this->createLessonTranslations();
        $this->createQuizTranslations();
        $this->createQuizQuestionTranslations();
        $this->createQuizOptionTranslations();
        $this->createContentTranslations();
        $this->createContentTopicTranslations();
        $this->createEducationalStageTranslations();
        $this->createEducationalPathTranslations();
        $this->createLevelTranslations();
        $this->createSchoolTranslations();
    }

    public function down(): void
    {
        Schema::dropIfExists('school_translations');
        Schema::dropIfExists('level_translations');
        Schema::dropIfExists('educational_path_translations');
        Schema::dropIfExists('educational_stage_translations');
        Schema::dropIfExists('content_topic_translations');
        Schema::dropIfExists('content_translations');
        Schema::dropIfExists('quiz_option_translations');
        Schema::dropIfExists('quiz_question_translations');
        Schema::dropIfExists('quiz_translations');
        Schema::dropIfExists('lesson_translations');
        Schema::dropIfExists('course_translations');
    }

    private function createCourseTranslations(): void
    {
        if (Schema::hasTable('course_translations')) {
            return;
        }

        Schema::create('course_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['course_id', 'locale'], 'course_trans_course_locale_uq');
            $table->index('locale', 'course_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createLessonTranslations(): void
    {
        if (Schema::hasTable('lesson_translations')) {
            return;
        }

        Schema::create('lesson_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->timestamps();

            $table->unique(['lesson_id', 'locale'], 'lesson_trans_lesson_locale_uq');
            $table->index('locale', 'lesson_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createQuizTranslations(): void
    {
        if (Schema::hasTable('quiz_translations')) {
            return;
        }

        Schema::create('quiz_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['quiz_id', 'locale'], 'quiz_trans_quiz_locale_uq');
            $table->index('locale', 'quiz_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createQuizQuestionTranslations(): void
    {
        if (Schema::hasTable('quiz_question_translations')) {
            return;
        }

        Schema::create('quiz_question_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_question_id')->constrained('quiz_questions')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->text('question')->nullable();
            $table->text('explanation')->nullable();
            $table->timestamps();

            $table->unique(['quiz_question_id', 'locale'], 'qq_trans_qq_locale_uq');
            $table->index('locale', 'qq_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createQuizOptionTranslations(): void
    {
        if (Schema::hasTable('quiz_option_translations')) {
            return;
        }

        Schema::create('quiz_option_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_option_id')->constrained('quiz_options')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->text('option_text')->nullable();
            $table->text('explanation')->nullable();
            $table->timestamps();

            $table->unique(['quiz_option_id', 'locale'], 'qo_trans_qo_locale_uq');
            $table->index('locale', 'qo_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createContentTranslations(): void
    {
        if (Schema::hasTable('content_translations')) {
            return;
        }

        Schema::create('content_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('content')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['content_id', 'locale'], 'content_trans_content_locale_uq');
            $table->index('locale', 'content_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createContentTopicTranslations(): void
    {
        if (Schema::hasTable('content_topic_translations')) {
            return;
        }

        Schema::create('content_topic_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_topic_id')->constrained('content_topics')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name')->nullable();
            $table->timestamps();

            $table->unique(['content_topic_id', 'locale'], 'ctopic_trans_topic_locale_uq');
            $table->index('locale', 'ctopic_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createEducationalStageTranslations(): void
    {
        if (Schema::hasTable('educational_stage_translations')) {
            $this->ensureUnique('educational_stage_translations', ['educational_stage_id', 'locale'], 'est_trans_stage_locale_uq');

            return;
        }

        Schema::create('educational_stage_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_stage_id')->constrained('educational_stages')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['educational_stage_id', 'locale'], 'est_trans_stage_locale_uq');
            $table->index('locale', 'est_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createEducationalPathTranslations(): void
    {
        if (Schema::hasTable('educational_path_translations')) {
            return;
        }

        Schema::create('educational_path_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_path_id')->constrained('educational_paths')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name')->nullable();
            $table->timestamps();

            $table->unique(['educational_path_id', 'locale'], 'epath_trans_path_locale_uq');
            $table->index('locale', 'epath_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createLevelTranslations(): void
    {
        if (Schema::hasTable('level_translations')) {
            return;
        }

        Schema::create('level_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained('levels')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name')->nullable();
            $table->timestamps();

            $table->unique(['level_id', 'locale'], 'level_trans_level_locale_uq');
            $table->index('locale', 'level_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createSchoolTranslations(): void
    {
        if (! Schema::hasTable('schools')) {
            return;
        }

        if (Schema::hasTable('school_translations')) {
            return;
        }

        Schema::create('school_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'locale'], 'school_trans_school_locale_uq');
            $table->index('locale', 'school_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    /**
     * @param  list<string>  $columns
     */
    private function ensureUnique(string $table, array $columns, string $indexName): void
    {
        $existing = collect(DB::select('SHOW INDEX FROM `'.$table.'`'))->pluck('Key_name');
        if ($existing->contains($indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
            $blueprint->unique($columns, $indexName);
        });
    }
};