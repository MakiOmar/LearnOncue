<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SQLite rebuilds tables when columns are dropped. Keep foreign keys off
     * for that rebuild so parent rows are not cascade-deleted.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        $this->createMissingTables();
        $this->backfill();
        $this->mirrorDefaultLocale();
        $this->dropLegacyCopies();
    }

    public function down(): void
    {
        throw new \RuntimeException('Dropping bilingual columns is irreversible. Restore the database from backup.');
    }

    private function createMissingTables(): void
    {
        $this->createTranslationTable('subject_translations', 'subject_id', 'subjects', 'subj_trans', ['name', 'description']);
        $this->createTranslationTable('school_type_translations', 'school_type_id', 'school_types', 'stype_trans', ['name', 'description']);
        $this->createTranslationTable('semester_translations', 'semester_id', 'semesters', 'sem_trans', ['name']);
        $this->createTranslationTable('currency_translations', 'currency_id', 'currencies', 'cur_trans', ['name', 'symbol']);

        if (! Schema::hasTable('site_setting_translations')) {
            Schema::create('site_setting_translations', function (Blueprint $table) {
                $table->id();
                $table->string('locale', 5);
                $table->string('site_name')->nullable();
                $table->string('site_tagline')->nullable();
                $table->string('hero_title')->nullable();
                $table->text('hero_subtitle')->nullable();
                $table->text('footer_text')->nullable();
                $table->timestamps();
                $table->unique('locale', 'site_setting_trans_locale_uq');
                $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
            });
        }
    }

    /**
     * @param  list<string>  $fields
     */
    private function createTranslationTable(string $table, string $foreignKey, string $parent, string $indexPrefix, array $fields): void
    {
        if (Schema::hasTable($table) || ! Schema::hasTable($parent)) {
            return;
        }

        Schema::create($table, function (Blueprint $blueprint) use ($foreignKey, $parent, $indexPrefix, $fields) {
            $blueprint->id();
            $blueprint->foreignId($foreignKey)->constrained($parent)->cascadeOnDelete();
            $blueprint->string('locale', 5);
            foreach ($fields as $field) {
                if ($field === 'description') {
                    $blueprint->text($field)->nullable();
                } elseif ($field === 'symbol') {
                    $blueprint->string($field, 10)->nullable();
                } else {
                    $blueprint->string($field)->nullable();
                }
            }
            $blueprint->timestamps();
            $blueprint->unique([$foreignKey, 'locale'], $indexPrefix.'_locale_uq');
            $blueprint->index('locale', $indexPrefix.'_locale_idx');
            $blueprint->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    private function backfill(): void
    {
        $this->backfillTitles('courses', 'course_translations', 'course_id', true);
        $this->backfillTitles('lessons', 'lesson_translations', 'lesson_id', true, true);
        $this->backfillTitles('quizzes', 'quiz_translations', 'quiz_id', true);
        $this->backfillQuestions();
        $this->backfillOptions();
        $this->backfillContent();
        $this->backfillTopics();
        $this->backfillStages();
        $this->backfillNamed('educational_paths', 'educational_path_translations', 'educational_path_id');
        $this->backfillNamed('levels', 'level_translations', 'level_id');
        $this->backfillSubjects();
        $this->backfillSchoolTypes();
        $this->backfillNamed('semesters', 'semester_translations', 'semester_id');
        $this->backfillCurrencies();
        $this->backfillSettings();
    }

    private function backfillTitles(string $table, string $translations, string $foreignKey, bool $descriptions, bool $lessonContent = false): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasTable($translations) || ! Schema::hasColumn($table, 'title_ar')) {
            return;
        }

        DB::table($table)->orderBy('id')->chunk(200, function ($rows) use ($translations, $foreignKey, $descriptions, $lessonContent) {
            foreach ($rows as $row) {
                $ar = ['title' => $this->text($row->title_ar ?? null) ?: $this->text($row->title ?? null)];
                $en = ['title' => $this->text($row->title_en ?? null)];
                if ($descriptions) {
                    $ar['description'] = $this->text($row->description_ar ?? null) ?: $this->text($row->description ?? null);
                    $en['description'] = $this->text($row->description_en ?? null);
                }
                if ($lessonContent) {
                    $ar['content'] = $this->text($row->content ?? null);
                }
                $this->upsertTranslation($translations, $foreignKey, (int) $row->id, 'ar', $ar);
                $this->upsertTranslation($translations, $foreignKey, (int) $row->id, 'en', $en);
            }
        });
    }

    private function backfillQuestions(): void
    {
        if (! Schema::hasTable('quiz_questions') || ! Schema::hasColumn('quiz_questions', 'question_ar')) {
            return;
        }

        DB::table('quiz_questions')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $this->upsertTranslation('quiz_question_translations', 'quiz_question_id', (int) $row->id, 'ar', [
                    'question' => $this->text($row->question_ar ?? null) ?: $this->text($row->question ?? null),
                    'explanation' => $this->text($row->explanation_ar ?? null) ?: $this->text($row->explanation ?? null),
                ]);
                $this->upsertTranslation('quiz_question_translations', 'quiz_question_id', (int) $row->id, 'en', [
                    'question' => $this->text($row->question_en ?? null),
                    'explanation' => $this->text($row->explanation_en ?? null),
                ]);
            }
        });
    }

    private function backfillOptions(): void
    {
        if (! Schema::hasTable('quiz_options') || ! Schema::hasColumn('quiz_options', 'option_text_ar')) {
            return;
        }

        DB::table('quiz_options')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $this->upsertTranslation('quiz_option_translations', 'quiz_option_id', (int) $row->id, 'ar', [
                    'option_text' => $this->text($row->option_text_ar ?? null) ?: $this->text($row->option_text ?? null),
                    'explanation' => $this->text($row->explanation_ar ?? null) ?: $this->text($row->explanation ?? null),
                ]);
                $this->upsertTranslation('quiz_option_translations', 'quiz_option_id', (int) $row->id, 'en', [
                    'option_text' => $this->text($row->option_text_en ?? null),
                    'explanation' => $this->text($row->explanation_en ?? null),
                ]);
            }
        });
    }

    private function backfillContent(): void
    {
        if (! Schema::hasTable('content') || ! Schema::hasColumn('content', 'title_ar')) {
            return;
        }

        DB::table('content')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $this->upsertTranslation('content_translations', 'content_id', (int) $row->id, 'ar', [
                    'title' => $this->text($row->title_ar ?? null),
                    'description' => $this->text($row->description_ar ?? null),
                ]);
                $this->upsertTranslation('content_translations', 'content_id', (int) $row->id, 'en', [
                    'title' => $this->text($row->title_en ?? null),
                    'description' => $this->text($row->description_en ?? null),
                ]);
            }
        });
    }

    private function backfillTopics(): void
    {
        if (! Schema::hasTable('content_topics') || ! Schema::hasColumn('content_topics', 'topic_name_ar')) {
            return;
        }

        DB::table('content_topics')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $this->upsertTranslation('content_topic_translations', 'content_topic_id', (int) $row->id, 'ar', [
                    'name' => $this->text($row->topic_name_ar ?? null),
                ]);
                $this->upsertTranslation('content_topic_translations', 'content_topic_id', (int) $row->id, 'en', [
                    'name' => $this->text($row->topic_name_en ?? null),
                ]);
            }
        });
    }

    private function backfillStages(): void
    {
        if (! Schema::hasTable('educational_stages') || ! Schema::hasColumn('educational_stages', 'name_ar')) {
            return;
        }

        DB::table('educational_stages')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $this->upsertTranslation('educational_stage_translations', 'educational_stage_id', (int) $row->id, 'ar', [
                    'name' => $this->text($row->name_ar ?? null) ?: $this->text($row->name ?? null),
                    'description' => $this->text($row->description_ar ?? null) ?: $this->text($row->description ?? null),
                ]);
                $this->upsertTranslation('educational_stage_translations', 'educational_stage_id', (int) $row->id, 'en', [
                    'name' => $this->text($row->name_en ?? null),
                ]);
            }
        });
    }

    private function backfillNamed(string $table, string $translations, string $foreignKey): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasTable($translations) || ! Schema::hasColumn($table, 'name_ar')) {
            return;
        }

        DB::table($table)->orderBy('id')->chunk(200, function ($rows) use ($translations, $foreignKey) {
            foreach ($rows as $row) {
                $this->upsertTranslation($translations, $foreignKey, (int) $row->id, 'ar', [
                    'name' => $this->text($row->name_ar ?? null) ?: $this->text($row->name ?? null),
                ]);
                $this->upsertTranslation($translations, $foreignKey, (int) $row->id, 'en', [
                    'name' => $this->text($row->name_en ?? null),
                ]);
            }
        });
    }

    private function backfillSubjects(): void
    {
        if (! Schema::hasTable('subjects') || ! Schema::hasColumn('subjects', 'name_ar')) {
            return;
        }

        DB::table('subjects')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $this->upsertTranslation('subject_translations', 'subject_id', (int) $row->id, 'ar', [
                    'name' => $this->text($row->name_ar ?? null) ?: $this->text($row->name ?? null),
                    'description' => $this->text($row->description ?? null),
                ]);
                $this->upsertTranslation('subject_translations', 'subject_id', (int) $row->id, 'en', [
                    'name' => $this->text($row->name_en ?? null),
                ]);
            }
        });
    }

    private function backfillSchoolTypes(): void
    {
        if (! Schema::hasTable('school_types') || ! Schema::hasColumn('school_types', 'name_ar')) {
            return;
        }

        DB::table('school_types')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $this->upsertTranslation('school_type_translations', 'school_type_id', (int) $row->id, 'ar', [
                    'name' => $this->text($row->name_ar ?? null) ?: $this->text($row->name ?? null),
                    'description' => $this->text($row->description_ar ?? null),
                ]);
                $this->upsertTranslation('school_type_translations', 'school_type_id', (int) $row->id, 'en', [
                    'name' => $this->text($row->name_en ?? null),
                    'description' => $this->text($row->description_en ?? null),
                ]);
            }
        });
    }

    private function backfillCurrencies(): void
    {
        if (! Schema::hasTable('currencies') || ! Schema::hasColumn('currencies', 'name_ar')) {
            return;
        }

        DB::table('currencies')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $this->upsertTranslation('currency_translations', 'currency_id', (int) $row->id, 'ar', [
                    'name' => $this->text($row->name_ar ?? null),
                    'symbol' => $this->text($row->symbol_ar ?? null),
                ]);
                $this->upsertTranslation('currency_translations', 'currency_id', (int) $row->id, 'en', [
                    'name' => $this->text($row->name ?? null),
                    'symbol' => $this->text($row->symbol ?? null),
                ]);
            }
        });
    }

    private function backfillSettings(): void
    {
        if (! Schema::hasTable('site_settings') || ! Schema::hasTable('site_setting_translations')) {
            return;
        }

        $stored = DB::table('site_settings')->pluck('value', 'key');
        $fields = ['site_name', 'site_tagline', 'hero_title', 'hero_subtitle', 'footer_text'];
        $ar = [];
        $en = [];
        foreach ($fields as $field) {
            $arabic = $this->text($stored[$field.'_ar'] ?? null);
            $plain = $this->text($stored[$field] ?? null);
            if ($arabic === null && $this->defaultLocale() === 'ar') {
                $arabic = $plain;
            }
            $ar[$field] = $arabic;
            $en[$field] = $plain;
        }

        $this->upsertSettingsLocale('ar', $ar);
        $this->upsertSettingsLocale('en', $en);
    }

    /**
     * @param  array<string, string|null>  $fields
     */
    private function upsertSettingsLocale(string $locale, array $fields): void
    {
        $fields = array_filter($fields, fn ($value) => $value !== null);
        if ($fields === [] || ! $this->localeExists($locale)) {
            return;
        }

        $existing = DB::table('site_setting_translations')->where('locale', $locale)->first();
        if ($existing) {
            return;
        }

        DB::table('site_setting_translations')->insert(array_merge($fields, [
            'locale' => $locale,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    /**
     * @param  array<string, string|null>  $fields
     */
    private function upsertTranslation(string $table, string $foreignKey, int $id, string $locale, array $fields): void
    {
        $fields = array_filter($fields, fn ($value) => $value !== null && $value !== '');
        if ($fields === [] || ! Schema::hasTable($table) || ! $this->localeExists($locale)) {
            return;
        }

        $existing = DB::table($table)->where($foreignKey, $id)->where('locale', $locale)->first();
        if ($existing) {
            $patch = [];
            foreach ($fields as $field => $value) {
                if ($this->text($existing->{$field} ?? null) === null) {
                    $patch[$field] = $value;
                }
            }
            if ($patch !== []) {
                $patch['updated_at'] = now();
                DB::table($table)->where('id', $existing->id)->update($patch);
            }

            return;
        }

        DB::table($table)->insert(array_merge($fields, [
            $foreignKey => $id,
            'locale' => $locale,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    private function mirrorDefaultLocale(): void
    {
        $locale = $this->defaultLocale();
        $this->mirror('courses', 'course_translations', 'course_id', $locale, ['title' => 'title', 'description' => 'description']);
        $this->mirror('lessons', 'lesson_translations', 'lesson_id', $locale, ['title' => 'title', 'description' => 'description', 'content' => 'content']);
        $this->mirror('quizzes', 'quiz_translations', 'quiz_id', $locale, ['title' => 'title', 'description' => 'description']);
        $this->mirror('quiz_questions', 'quiz_question_translations', 'quiz_question_id', $locale, ['question' => 'question', 'explanation' => 'explanation']);
        $this->mirror('quiz_options', 'quiz_option_translations', 'quiz_option_id', $locale, ['option_text' => 'option_text', 'explanation' => 'explanation']);
        $this->mirror('educational_stages', 'educational_stage_translations', 'educational_stage_id', $locale, ['name' => 'name', 'description' => 'description']);
        $this->mirror('educational_paths', 'educational_path_translations', 'educational_path_id', $locale, ['name' => 'name']);
        $this->mirror('levels', 'level_translations', 'level_id', $locale, ['name' => 'name']);
        $this->mirror('subjects', 'subject_translations', 'subject_id', $locale, ['name' => 'name', 'description' => 'description']);
        $this->mirror('school_types', 'school_type_translations', 'school_type_id', $locale, ['name' => 'name']);
        $this->mirror('semesters', 'semester_translations', 'semester_id', $locale, ['name' => 'name']);
        $this->mirror('currencies', 'currency_translations', 'currency_id', $locale, ['name' => 'name', 'symbol' => 'symbol']);
    }

    /**
     * @param  array<string, string>  $columns
     */
    private function mirror(string $table, string $translations, string $foreignKey, string $locale, array $columns): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasTable($translations)) {
            return;
        }

        DB::table($translations)->where('locale', $locale)->orderBy('id')->chunk(200, function ($rows) use ($table, $foreignKey, $columns) {
            foreach ($rows as $row) {
                $update = [];
                foreach ($columns as $from => $to) {
                    if (! Schema::hasColumn($table, $to)) {
                        continue;
                    }
                    $value = $this->text($row->{$from} ?? null);
                    if ($value !== null) {
                        $update[$to] = $value;
                    }
                }
                if ($update !== []) {
                    DB::table($table)->where('id', $row->{$foreignKey})->update($update);
                }
            }
        });
    }

    private function dropLegacyCopies(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            $this->dropColumns('courses', ['title_ar', 'title_en', 'description_ar', 'description_en']);
            $this->dropColumns('lessons', ['title_ar', 'title_en', 'description_ar', 'description_en']);
            $this->dropColumns('quizzes', ['title_ar', 'title_en', 'description_ar', 'description_en']);
            $this->dropColumns('quiz_questions', ['question_ar', 'question_en', 'explanation_ar', 'explanation_en']);
            $this->dropColumns('quiz_options', ['option_text_ar', 'option_text_en', 'explanation_ar', 'explanation_en']);
            $this->dropColumns('content', ['title_ar', 'title_en', 'description_ar', 'description_en']);
            $this->dropColumns('content_topics', ['topic_name_ar', 'topic_name_en']);
            $this->dropColumns('educational_stages', ['name_ar', 'name_en', 'description_ar']);
            $this->dropColumns('educational_paths', ['name_ar', 'name_en']);
            $this->dropColumns('levels', ['name_ar', 'name_en']);
            $this->dropColumns('subjects', ['name_ar', 'name_en']);
            $this->dropColumns('school_types', ['name_ar', 'name_en', 'description_ar', 'description_en']);
            $this->dropColumns('semesters', ['name_ar', 'name_en']);
            $this->dropColumns('currencies', ['name_ar', 'symbol_ar']);
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        if (Schema::hasTable('site_settings')) {
            DB::table('site_settings')->whereIn('key', [
                'site_name', 'site_name_ar', 'site_tagline', 'site_tagline_ar',
                'hero_title', 'hero_title_ar', 'hero_subtitle', 'hero_subtitle_ar',
                'footer_text', 'footer_text_ar',
            ])->delete();
        }
    }

    /**
     * @param  list<string>  $columns
     */
    private function dropColumns(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $existing = array_values(array_filter($columns, fn (string $column) => Schema::hasColumn($table, $column)));
        if ($existing === []) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($existing) {
            $blueprint->dropColumn($existing);
        });
    }

    private function defaultLocale(): string
    {
        if (Schema::hasTable('site_settings')) {
            $stored = DB::table('site_settings')->where('key', 'default_language')->value('value');
            if (is_string($stored) && $this->localeExists(strtolower(substr($stored, 0, 5)))) {
                return strtolower(substr($stored, 0, 5));
            }
        }

        $code = Schema::hasTable('site_languages')
            ? DB::table('site_languages')->where('is_default', true)->value('code')
            : null;

        return is_string($code) && $code !== '' ? $code : 'ar';
    }

    private function localeExists(string $locale): bool
    {
        return Schema::hasTable('site_languages')
            && DB::table('site_languages')->where('code', $locale)->exists();
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $value;
    }
};
