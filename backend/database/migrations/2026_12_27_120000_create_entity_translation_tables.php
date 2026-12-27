<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
        Schema::create('course_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['course_id', 'locale']);
            $table->index('locale');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createLessonTranslations(): void
    {
        Schema::create('lesson_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->timestamps();

            $table->unique(['lesson_id', 'locale']);
            $table->index('locale');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createQuizTranslations(): void
    {
        Schema::create('quiz_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['quiz_id', 'locale']);
            $table->index('locale');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createQuizQuestionTranslations(): void
    {
        Schema::create('quiz_question_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_question_id')->constrained('quiz_questions')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->text('question')->nullable();
            $table->text('explanation')->nullable();
            $table->timestamps();

            $table->unique(['quiz_question_id', 'locale']);
            $table->index('locale');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createQuizOptionTranslations(): void
    {
        Schema::create('quiz_option_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_option_id')->constrained('quiz_options')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->text('option_text')->nullable();
            $table->text('explanation')->nullable();
            $table->timestamps();

            $table->unique(['quiz_option_id', 'locale']);
            $table->index('locale');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createContentTranslations(): void
    {
        Schema::create('content_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('content')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['content_id', 'locale']);
            $table->index('locale');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createContentTopicTranslations(): void
    {
        Schema::create('content_topic_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_topic_id')->constrained('content_topics')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name')->nullable();
            $table->timestamps();

            $table->unique(['content_topic_id', 'locale']);
            $table->index('locale');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createEducationalStageTranslations(): void
    {
        Schema::create('educational_stage_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_stage_id')->constrained('educational_stages')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['educational_stage_id', 'locale']);
            $table->index('locale');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createEducationalPathTranslations(): void
    {
        Schema::create('educational_path_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_path_id')->constrained('educational_paths')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name')->nullable();
            $table->timestamps();

            $table->unique(['educational_path_id', 'locale']);
            $table->index('locale');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createLevelTranslations(): void
    {
        Schema::create('level_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained('levels')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name')->nullable();
            $table->timestamps();

            $table->unique(['level_id', 'locale']);
            $table->index('locale');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function createSchoolTranslations(): void
    {
        Schema::create('school_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'locale']);
            $table->index('locale');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }
};