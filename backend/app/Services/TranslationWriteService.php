<?php

namespace App\Services;

use App\Models\Content;
use App\Models\ContentTopic;
use App\Models\ContentTopicTranslation;
use App\Models\ContentTranslation;
use App\Models\Course;
use App\Models\CourseTranslation;
use App\Models\EducationalPath;
use App\Models\EducationalPathTranslation;
use App\Models\EducationalStage;
use App\Models\EducationalStageTranslation;
use App\Models\Lesson;
use App\Models\LessonTranslation;
use App\Models\Level;
use App\Models\LevelTranslation;
use App\Models\Quiz;
use App\Models\QuizOption;
use App\Models\QuizOptionTranslation;
use App\Models\QuizQuestion;
use App\Models\QuizQuestionTranslation;
use App\Models\QuizTranslation;
use App\Models\School;
use App\Models\SchoolTranslation;
use App\Support\ActiveSiteLocales;
use Illuminate\Validation\ValidationException;
use Closure;

class TranslationWriteService
{
    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public function nestedTranslationRules(array $fields, int $stringMax = 5000): array
    {
        $rules = [
            'translations' => ['nullable', 'array', $this->activeLocaleKeysRule()],
        ];

        foreach (ActiveSiteLocales::codes() as $locale) {
            $rules["translations.{$locale}"] = 'nullable|array';
            foreach ($fields as $field) {
                $rules["translations.{$locale}.{$field}"] = 'nullable|string|max:'.$stringMax;
            }
        }

        return $rules;
    }

    private function activeLocaleKeysRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_array($value)) {
                return;
            }

            foreach (array_keys($value) as $locale) {
                if (! ActiveSiteLocales::isActive(strtolower((string) $locale))) {
                    $fail("Locale \"{$locale}\" is not active.");
                }
            }
        };
    }

    /**
     * @param  array<string, mixed>|null  $nested
     */
    public function assertActiveLocales(?array $nested): void
    {
        if ($nested === null) {
            return;
        }

        $this->assertActiveLocalesInMerged($nested);
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     */
    private function assertActiveLocalesInMerged(array $byLocale): void
    {
        foreach (array_keys($byLocale) as $locale) {
            if (! ActiveSiteLocales::isActive(strtolower((string) $locale))) {
                throw ValidationException::withMessages([
                    'translations' => ["Locale \"{$locale}\" is not active."],
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $nested
     */
    public function syncCourse(Course $course, array $validated, ?array $nested = null): void
    {
        $byLocale = $this->mergeLocales(
            $nested,
            $this->legacyCourseLocales($validated),
        );
        $this->assertActiveLocalesInMerged($byLocale);

        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            CourseTranslation::updateOrCreate(
                ['course_id' => $course->id, 'locale' => $locale],
                \App\Support\HtmlSanitizer::sanitizeKeys($fields, ['description']),
            );
        }

        $legacy = $this->mirrorCourseLegacy($byLocale);
        if ($legacy !== []) {
            $course->update($legacy);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $nested
     */
    public function syncLesson(Lesson $lesson, array $validated, ?array $nested = null): void
    {
        $byLocale = $this->mergeLocales(
            $nested,
            $this->legacyLessonLocales($validated),
        );
        $this->assertActiveLocalesInMerged($byLocale);

        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            LessonTranslation::updateOrCreate(
                ['lesson_id' => $lesson->id, 'locale' => $locale],
                \App\Support\HtmlSanitizer::sanitizeKeys($fields, ['description', 'content']),
            );
        }

        $legacy = $this->mirrorLessonLegacy($byLocale);
        if ($legacy !== []) {
            $lesson->update($legacy);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $nested
     */
    public function syncQuiz(Quiz $quiz, array $validated, ?array $nested = null): void
    {
        $byLocale = $this->mergeLocales(
            $nested,
            $this->legacyQuizLocales($validated),
        );
        $this->assertActiveLocalesInMerged($byLocale);

        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            QuizTranslation::updateOrCreate(
                ['quiz_id' => $quiz->id, 'locale' => $locale],
                \App\Support\HtmlSanitizer::sanitizeKeys($fields, ['description']),
            );
        }

        $legacy = $this->mirrorQuizLegacy($byLocale);
        if ($legacy !== []) {
            $quiz->update($legacy);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $nested
     */
    public function syncQuizQuestion(QuizQuestion $question, array $validated, ?array $nested = null): void
    {
        $byLocale = $this->mergeLocales(
            $nested,
            $this->legacyQuizQuestionLocales($validated),
        );
        $this->assertActiveLocalesInMerged($byLocale);

        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            QuizQuestionTranslation::updateOrCreate(
                ['quiz_question_id' => $question->id, 'locale' => $locale],
                \App\Support\HtmlSanitizer::sanitizeKeys($fields, ['question', 'explanation']),
            );
        }

        $legacy = $this->mirrorQuizQuestionLegacy($byLocale);
        if ($legacy !== []) {
            $question->update($legacy);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $nested
     */
    public function syncQuizOption(QuizOption $option, array $validated, ?array $nested = null): void
    {
        $byLocale = $this->mergeLocales(
            $nested,
            $this->legacyQuizOptionLocales($validated),
        );
        $this->assertActiveLocalesInMerged($byLocale);

        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            QuizOptionTranslation::updateOrCreate(
                ['quiz_option_id' => $option->id, 'locale' => $locale],
                \App\Support\HtmlSanitizer::sanitizeKeys($fields, ['option_text', 'explanation']),
            );
        }

        $legacy = $this->mirrorQuizOptionLegacy($byLocale);
        if ($legacy !== []) {
            $option->update($legacy);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $nested
     */
    public function syncContent(Content $content, array $validated, ?array $nested = null): void
    {
        $byLocale = $this->mergeLocales(
            $nested,
            $this->legacyContentLocales($validated),
        );
        $this->assertActiveLocalesInMerged($byLocale);

        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            ContentTranslation::updateOrCreate(
                ['content_id' => $content->id, 'locale' => $locale],
                \App\Support\HtmlSanitizer::sanitizeKeys($fields, ['description']),
            );
        }

        $legacy = $this->mirrorContentLegacy($byLocale);
        if ($legacy !== []) {
            $content->update($legacy);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $nested
     */
    public function syncContentTopic(ContentTopic $topic, array $validated, ?array $nested = null): void
    {
        $byLocale = $this->mergeLocales($nested, $this->legacyContentTopicLocales($validated));
        $this->assertActiveLocalesInMerged($byLocale);

        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            ContentTopicTranslation::updateOrCreate(
                ['content_topic_id' => $topic->id, 'locale' => $locale],
                $fields,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $nested
     */
    public function syncEducationalStage(EducationalStage $stage, array $validated, ?array $nested = null): void
    {
        $byLocale = $this->mergeLocales($nested, $this->legacyEducationalStageLocales($validated));
        $this->assertActiveLocalesInMerged($byLocale);

        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            EducationalStageTranslation::updateOrCreate(
                ['educational_stage_id' => $stage->id, 'locale' => $locale],
                $fields,
            );
        }

        $legacy = $this->mirrorEducationalStageLegacy($byLocale);
        if ($legacy !== []) {
            $stage->update($legacy);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $nested
     */
    public function syncEducationalPath(EducationalPath $path, array $validated, ?array $nested = null): void
    {
        $byLocale = $this->mergeLocales($nested, $this->legacyEducationalPathLocales($validated));
        $this->assertActiveLocalesInMerged($byLocale);

        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            EducationalPathTranslation::updateOrCreate(
                ['educational_path_id' => $path->id, 'locale' => $locale],
                $fields,
            );
        }

        $legacy = $this->mirrorEducationalPathLegacy($byLocale);
        if ($legacy !== []) {
            $path->update($legacy);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $nested
     */
    public function syncLevel(Level $level, array $validated, ?array $nested = null): void
    {
        $byLocale = $this->mergeLocales($nested, $this->legacyLevelLocales($validated));
        $this->assertActiveLocalesInMerged($byLocale);

        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            LevelTranslation::updateOrCreate(
                ['level_id' => $level->id, 'locale' => $locale],
                $fields,
            );
        }

        $legacy = $this->mirrorLevelLegacy($byLocale);
        if ($legacy !== []) {
            $level->update($legacy);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $nested
     */
    public function syncSchool(School $school, array $validated, ?array $nested = null): void
    {
        $byLocale = $this->mergeLocales($nested, $this->legacySchoolLocales($validated));
        $this->assertActiveLocalesInMerged($byLocale);

        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            SchoolTranslation::updateOrCreate(
                ['school_id' => $school->id, 'locale' => $locale],
                $fields,
            );
        }

        $legacy = $this->mirrorSchoolLegacy($byLocale);
        if ($legacy !== []) {
            $school->update($legacy);
        }
    }

    /**
     * @param  array<string, mixed>|null  $nested
     * @param  array<string, array<string, mixed>>  $fromLegacy
     * @return array<string, array<string, mixed>>
     */
    private function mergeLocales(?array $nested, array $fromLegacy): array
    {
        $merged = $fromLegacy;
        if ($nested === null) {
            return $merged;
        }

        foreach ($nested as $locale => $fields) {
            if (! is_array($fields)) {
                continue;
            }
            $locale = strtolower((string) $locale);
            $merged[$locale] = array_merge($merged[$locale] ?? [], array_filter(
                $fields,
                fn ($value) => $value !== null,
            ));
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, array<string, mixed>>
     */
    private function legacyCourseLocales(array $validated): array
    {
        $out = [];
        if (array_key_exists('title_ar', $validated) || array_key_exists('description_ar', $validated)) {
            $out['ar'] = array_filter([
                'title' => $validated['title_ar'] ?? null,
                'description' => $validated['description_ar'] ?? null,
            ], fn ($v) => $v !== null);
        }
        if (array_key_exists('title_en', $validated) || array_key_exists('description_en', $validated)) {
            $out['en'] = array_filter([
                'title' => $validated['title_en'] ?? null,
                'description' => $validated['description_en'] ?? null,
            ], fn ($v) => $v !== null);
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @return array<string, mixed>
     */
    private function mirrorCourseLegacy(array $byLocale): array
    {
        $legacy = [];
        if (isset($byLocale['ar']['title'])) {
            $legacy['title_ar'] = $byLocale['ar']['title'];
        }
        if (isset($byLocale['ar']['description'])) {
            $legacy['description_ar'] = $byLocale['ar']['description'];
        }
        if (isset($byLocale['en']['title'])) {
            $legacy['title_en'] = $byLocale['en']['title'];
        }
        if (isset($byLocale['en']['description'])) {
            $legacy['description_en'] = $byLocale['en']['description'];
        }

        return $legacy;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function legacyLessonLocales(array $validated): array
    {
        $out = [];
        foreach (['ar', 'en'] as $locale) {
            $fields = array_filter([
                'title' => $validated['title_'.$locale] ?? null,
                'description' => $validated['description_'.$locale] ?? null,
                'content' => $locale === 'ar' ? ($validated['content'] ?? null) : null,
            ], fn ($v) => $v !== null);
            if ($fields !== []) {
                $out[$locale] = $fields;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @return array<string, mixed>
     */
    private function mirrorLessonLegacy(array $byLocale): array
    {
        $legacy = [];
        foreach (['ar', 'en'] as $locale) {
            if (isset($byLocale[$locale]['title'])) {
                $legacy['title_'.$locale] = $byLocale[$locale]['title'];
            }
            if (isset($byLocale[$locale]['description'])) {
                $legacy['description_'.$locale] = $byLocale[$locale]['description'];
            }
        }
        if (isset($byLocale['ar']['content'])) {
            $legacy['content'] = $byLocale['ar']['content'];
        }

        return $legacy;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function legacyQuizLocales(array $validated): array
    {
        $out = [];
        foreach (['ar', 'en'] as $locale) {
            $fields = array_filter([
                'title' => $validated['title_'.$locale] ?? null,
                'description' => $validated['description_'.$locale] ?? null,
            ], fn ($v) => $v !== null);
            if ($fields !== []) {
                $out[$locale] = $fields;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @return array<string, mixed>
     */
    private function mirrorQuizLegacy(array $byLocale): array
    {
        $legacy = [];
        foreach (['ar', 'en'] as $locale) {
            if (isset($byLocale[$locale]['title'])) {
                $legacy['title_'.$locale] = $byLocale[$locale]['title'];
            }
            if (isset($byLocale[$locale]['description'])) {
                $legacy['description_'.$locale] = $byLocale[$locale]['description'];
            }
        }

        return $legacy;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function legacyQuizQuestionLocales(array $validated): array
    {
        $out = [];
        foreach (['ar', 'en'] as $locale) {
            $fields = array_filter([
                'question' => $validated['question_'.$locale] ?? null,
                'explanation' => $validated['explanation_'.$locale] ?? null,
            ], fn ($v) => $v !== null);
            if ($fields !== []) {
                $out[$locale] = $fields;
            }
        }
        if (isset($validated['question']) && ! isset($out['ar']['question'])) {
            $out['ar']['question'] = $validated['question'];
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @return array<string, mixed>
     */
    private function mirrorQuizQuestionLegacy(array $byLocale): array
    {
        $legacy = [];
        foreach (['ar', 'en'] as $locale) {
            if (isset($byLocale[$locale]['question'])) {
                $legacy['question_'.$locale] = $byLocale[$locale]['question'];
            }
            if (isset($byLocale[$locale]['explanation'])) {
                $legacy['explanation_'.$locale] = $byLocale[$locale]['explanation'];
            }
        }
        if (isset($byLocale['ar']['question'])) {
            $legacy['question'] = $byLocale['ar']['question'];
        }

        return $legacy;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function legacyQuizOptionLocales(array $validated): array
    {
        $out = [];
        foreach (['ar', 'en'] as $locale) {
            $fields = array_filter([
                'option_text' => $validated['option_text_'.$locale] ?? null,
                'explanation' => $validated['explanation_'.$locale] ?? null,
            ], fn ($v) => $v !== null);
            if ($fields !== []) {
                $out[$locale] = $fields;
            }
        }
        if (isset($validated['option_text']) && ! isset($out['ar']['option_text'])) {
            $out['ar']['option_text'] = $validated['option_text'];
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @return array<string, mixed>
     */
    private function mirrorQuizOptionLegacy(array $byLocale): array
    {
        $legacy = [];
        foreach (['ar', 'en'] as $locale) {
            if (isset($byLocale[$locale]['option_text'])) {
                $legacy['option_text_'.$locale] = $byLocale[$locale]['option_text'];
            }
            if (isset($byLocale[$locale]['explanation'])) {
                $legacy['explanation_'.$locale] = $byLocale[$locale]['explanation'];
            }
        }
        if (isset($byLocale['ar']['option_text'])) {
            $legacy['option_text'] = $byLocale['ar']['option_text'];
        }

        return $legacy;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function legacyContentLocales(array $validated): array
    {
        $out = [];
        foreach (['ar', 'en'] as $locale) {
            $fields = array_filter([
                'title' => $validated['title_'.$locale] ?? null,
                'description' => $validated['description_'.$locale] ?? null,
            ], fn ($v) => $v !== null);
            if ($fields !== []) {
                $out[$locale] = $fields;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @return array<string, mixed>
     */
    private function mirrorContentLegacy(array $byLocale): array
    {
        $legacy = [];
        foreach (['ar', 'en'] as $locale) {
            if (isset($byLocale[$locale]['title'])) {
                $legacy['title_'.$locale] = $byLocale[$locale]['title'];
            }
            if (isset($byLocale[$locale]['description'])) {
                $legacy['description_'.$locale] = $byLocale[$locale]['description'];
            }
        }

        return $legacy;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function legacyContentTopicLocales(array $validated): array
    {
        $out = [];
        if (array_key_exists('topic_name_ar', $validated)) {
            $out['ar'] = array_filter(['name' => $validated['topic_name_ar']], fn ($v) => $v !== null);
        }
        if (array_key_exists('topic_name_en', $validated)) {
            $out['en'] = array_filter(['name' => $validated['topic_name_en']], fn ($v) => $v !== null);
        }

        return $out;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function legacyEducationalStageLocales(array $validated): array
    {
        $out = [];
        if (array_key_exists('name_ar', $validated) || array_key_exists('description_ar', $validated)) {
            $out['ar'] = array_filter([
                'name' => $validated['name_ar'] ?? null,
                'description' => $validated['description_ar'] ?? null,
            ], fn ($v) => $v !== null);
        }
        if (array_key_exists('name_en', $validated)) {
            $out['en'] = array_filter(['name' => $validated['name_en'] ?? null], fn ($v) => $v !== null);
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @return array<string, mixed>
     */
    private function mirrorEducationalStageLegacy(array $byLocale): array
    {
        $legacy = [];
        if (isset($byLocale['ar']['name'])) {
            $legacy['name_ar'] = $byLocale['ar']['name'];
        }
        if (isset($byLocale['ar']['description'])) {
            $legacy['description_ar'] = $byLocale['ar']['description'];
        }
        if (isset($byLocale['en']['name'])) {
            $legacy['name_en'] = $byLocale['en']['name'];
        }

        return $legacy;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function legacyEducationalPathLocales(array $validated): array
    {
        $out = [];
        foreach (['ar', 'en'] as $locale) {
            $key = 'name_'.$locale;
            if (array_key_exists($key, $validated)) {
                $fields = array_filter(['name' => $validated[$key]], fn ($v) => $v !== null);
                if ($fields !== []) {
                    $out[$locale] = $fields;
                }
            }
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @return array<string, mixed>
     */
    private function mirrorEducationalPathLegacy(array $byLocale): array
    {
        $legacy = [];
        foreach (['ar', 'en'] as $locale) {
            if (isset($byLocale[$locale]['name'])) {
                $legacy['name_'.$locale] = $byLocale[$locale]['name'];
            }
        }

        return $legacy;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function legacyLevelLocales(array $validated): array
    {
        $out = [];
        foreach (['ar', 'en'] as $locale) {
            $key = 'name_'.$locale;
            if (array_key_exists($key, $validated)) {
                $fields = array_filter(['name' => $validated[$key]], fn ($v) => $v !== null);
                if ($fields !== []) {
                    $out[$locale] = $fields;
                }
            }
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @return array<string, mixed>
     */
    private function mirrorLevelLegacy(array $byLocale): array
    {
        $legacy = [];
        foreach (['ar', 'en'] as $locale) {
            if (isset($byLocale[$locale]['name'])) {
                $legacy['name_'.$locale] = $byLocale[$locale]['name'];
            }
        }

        return $legacy;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function legacySchoolLocales(array $validated): array
    {
        return $this->legacyLevelLocales($validated);
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @return array<string, mixed>
     */
    private function mirrorSchoolLegacy(array $byLocale): array
    {
        return $this->mirrorLevelLegacy($byLocale);
    }
}