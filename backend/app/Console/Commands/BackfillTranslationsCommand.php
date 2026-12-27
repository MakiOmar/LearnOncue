<?php

namespace App\Console\Commands;

use App\Models\Content;
use App\Models\ContentTopic;
use App\Models\Course;
use App\Models\EducationalPath;
use App\Models\EducationalStage;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Quiz;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\School;
use App\Services\TranslationWriteService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class BackfillTranslationsCommand extends Command
{
    protected $signature = 'translations:backfill
        {--entity=all : Entity to backfill (all, courses, lessons, quizzes, quiz_questions, quiz_options, content, content_topics, educational_stages, educational_paths, levels, schools)}
        {--chunk=200 : Rows per chunk}
        {--dry-run : Count rows without writing}';

    protected $description = 'Copy legacy bilingual columns into translation tables (idempotent; does not drop legacy columns)';

    public function handle(TranslationWriteService $writer): int
    {
        $entity = strtolower((string) $this->option('entity'));
        $chunk = max(1, (int) $this->option('chunk'));
        $dryRun = (bool) $this->option('dry-run');

        $handlers = [
            'courses' => fn () => $this->backfillCourses($writer, $chunk, $dryRun),
            'lessons' => fn () => $this->backfillLessons($writer, $chunk, $dryRun),
            'quizzes' => fn () => $this->backfillQuizzes($writer, $chunk, $dryRun),
            'quiz_questions' => fn () => $this->backfillQuizQuestions($writer, $chunk, $dryRun),
            'quiz_options' => fn () => $this->backfillQuizOptions($writer, $chunk, $dryRun),
            'content' => fn () => $this->backfillContent($writer, $chunk, $dryRun),
            'content_topics' => fn () => $this->backfillContentTopics($writer, $chunk, $dryRun),
            'educational_stages' => fn () => $this->backfillEducationalStages($writer, $chunk, $dryRun),
            'educational_paths' => fn () => $this->backfillEducationalPaths($writer, $chunk, $dryRun),
            'levels' => fn () => $this->backfillLevels($writer, $chunk, $dryRun),
            'schools' => fn () => $this->backfillSchools($writer, $chunk, $dryRun),
        ];

        if ($entity === 'all') {
            $total = 0;
            foreach ($handlers as $name => $handler) {
                $count = $handler();
                $this->line(sprintf('%s: %d row(s)', $name, $count));
                $total += $count;
            }
            $this->info(($dryRun ? 'Would process ' : 'Processed ').$total.' row(s) across entities.');

            return self::SUCCESS;
        }

        if (! isset($handlers[$entity])) {
            $this->error('Unknown entity: '.$entity);

            return self::FAILURE;
        }

        $count = $handlers[$entity]();
        $this->info(($dryRun ? 'Would process ' : 'Processed ').$count.' row(s).');

        return self::SUCCESS;
    }

    private function backfillCourses(TranslationWriteService $writer, int $chunk, bool $dryRun): int
    {
        return $this->chunkModel(Course::class, $chunk, $dryRun, function (Course $course) use ($writer) {
            $writer->syncCourse($course, $course->only([
                'title_ar', 'title_en', 'description_ar', 'description_en',
            ]), null);
        });
    }

    private function backfillLessons(TranslationWriteService $writer, int $chunk, bool $dryRun): int
    {
        return $this->chunkModel(Lesson::class, $chunk, $dryRun, function (Lesson $lesson) use ($writer) {
            $writer->syncLesson($lesson, $lesson->only([
                'title', 'title_ar', 'title_en', 'description_ar', 'description_en', 'content',
            ]), null);
        });
    }

    private function backfillQuizzes(TranslationWriteService $writer, int $chunk, bool $dryRun): int
    {
        return $this->chunkModel(Quiz::class, $chunk, $dryRun, function (Quiz $quiz) use ($writer) {
            $writer->syncQuiz($quiz, $quiz->only([
                'title_ar', 'title_en', 'description_ar', 'description_en',
            ]), null);
        });
    }

    private function backfillQuizQuestions(TranslationWriteService $writer, int $chunk, bool $dryRun): int
    {
        return $this->chunkModel(QuizQuestion::class, $chunk, $dryRun, function (QuizQuestion $question) use ($writer) {
            $writer->syncQuizQuestion($question, $question->only([
                'question', 'question_ar', 'question_en', 'explanation_ar', 'explanation_en',
            ]), null);
        });
    }

    private function backfillQuizOptions(TranslationWriteService $writer, int $chunk, bool $dryRun): int
    {
        return $this->chunkModel(QuizOption::class, $chunk, $dryRun, function (QuizOption $option) use ($writer) {
            $writer->syncQuizOption($option, $option->only([
                'option_text', 'option_text_ar', 'option_text_en', 'explanation', 'explanation_ar', 'explanation_en',
            ]), null);
        });
    }

    private function backfillContent(TranslationWriteService $writer, int $chunk, bool $dryRun): int
    {
        return $this->chunkModel(Content::class, $chunk, $dryRun, function (Content $content) use ($writer) {
            $writer->syncContent($content, $content->only([
                'title_ar', 'title_en', 'description_ar', 'description_en',
            ]), null);
        });
    }

    private function backfillContentTopics(TranslationWriteService $writer, int $chunk, bool $dryRun): int
    {
        if (! Schema::hasTable('content_topics')) {
            return 0;
        }

        return $this->chunkModel(ContentTopic::class, $chunk, $dryRun, function (ContentTopic $topic) use ($writer) {
            $writer->syncContentTopic($topic, [
                'topic_name_ar' => $topic->topic_name_ar,
                'topic_name_en' => $topic->topic_name_en,
            ], null);
        });
    }

    private function backfillEducationalStages(TranslationWriteService $writer, int $chunk, bool $dryRun): int
    {
        return $this->chunkModel(EducationalStage::class, $chunk, $dryRun, function (EducationalStage $stage) use ($writer) {
            $writer->syncEducationalStage($stage, $stage->only([
                'name_ar', 'name_en', 'description_ar',
            ]), null);
        });
    }

    private function backfillEducationalPaths(TranslationWriteService $writer, int $chunk, bool $dryRun): int
    {
        return $this->chunkModel(EducationalPath::class, $chunk, $dryRun, function (EducationalPath $path) use ($writer) {
            $writer->syncEducationalPath($path, $path->only(['name_ar', 'name_en']), null);
        });
    }

    private function backfillLevels(TranslationWriteService $writer, int $chunk, bool $dryRun): int
    {
        return $this->chunkModel(Level::class, $chunk, $dryRun, function (Level $level) use ($writer) {
            $writer->syncLevel($level, $level->only(['name_ar', 'name_en']), null);
        });
    }

    private function backfillSchools(TranslationWriteService $writer, int $chunk, bool $dryRun): int
    {
        if (! Schema::hasTable('schools')) {
            return 0;
        }

        return $this->chunkModel(School::class, $chunk, $dryRun, function (School $school) use ($writer) {
            $writer->syncSchool($school, $school->only(['name_ar', 'name_en']), null);
        });
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  callable(Model): void  $sync
     */
    private function chunkModel(string $modelClass, int $chunk, bool $dryRun, callable $sync): int
    {
        $table = (new $modelClass)->getTable();
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $count = 0;
        $modelClass::query()->orderBy('id')->chunkById($chunk, function ($rows) use ($dryRun, $sync, &$count) {
            foreach ($rows as $row) {
                $count++;
                if (! $dryRun) {
                    $sync($row);
                }
            }
        });

        return $count;
    }
}