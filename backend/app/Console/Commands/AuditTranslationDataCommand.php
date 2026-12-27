<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditTranslationDataCommand extends Command
{
    protected $signature = 'translations:audit {--json : Output JSON instead of a table}';

    protected $description = 'Read-only counts of rows and non-empty legacy translated columns (run per customer database)';

    /**
     * @var list<array{table: string, columns: list<string>}>
     */
    private array $entities = [
        ['table' => 'courses', 'columns' => ['title', 'title_ar', 'title_en', 'description', 'description_ar', 'description_en']],
        ['table' => 'lessons', 'columns' => ['title', 'title_ar', 'title_en', 'description', 'description_ar', 'description_en', 'content']],
        ['table' => 'quizzes', 'columns' => ['title', 'title_ar', 'title_en', 'description', 'description_ar', 'description_en']],
        ['table' => 'quiz_questions', 'columns' => ['question', 'question_ar', 'question_en', 'explanation', 'explanation_ar', 'explanation_en']],
        ['table' => 'quiz_options', 'columns' => ['option_text', 'option_text_ar', 'option_text_en', 'explanation', 'explanation_ar', 'explanation_en']],
        ['table' => 'content', 'columns' => ['title_ar', 'title_en', 'description_ar', 'description_en']],
        ['table' => 'content_topics', 'columns' => ['topic_name_ar', 'topic_name_en']],
        ['table' => 'educational_stages', 'columns' => ['name', 'name_ar', 'name_en', 'description', 'description_ar']],
        ['table' => 'educational_paths', 'columns' => ['name', 'name_ar', 'name_en']],
        ['table' => 'levels', 'columns' => ['name', 'name_ar', 'name_en']],
        ['table' => 'schools', 'columns' => ['name', 'name_ar', 'name_en']],
    ];

    public function handle(): int
    {
        $rows = [];

        foreach ($this->entities as $entity) {
            $table = $entity['table'];
            if (! Schema::hasTable($table)) {
                $rows[] = [
                    'table' => $table,
                    'column' => '(table missing)',
                    'total_rows' => null,
                    'non_empty' => null,
                ];

                continue;
            }

            $total = (int) DB::table($table)->count();

            foreach ($entity['columns'] as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    $rows[] = [
                        'table' => $table,
                        'column' => $column.' (column missing)',
                        'total_rows' => $total,
                        'non_empty' => null,
                    ];

                    continue;
                }

                $nonEmpty = (int) DB::table($table)
                    ->whereNotNull($column)
                    ->where($column, '!=', '')
                    ->count();

                $rows[] = [
                    'table' => $table,
                    'column' => $column,
                    'total_rows' => $total,
                    'non_empty' => $nonEmpty,
                ];
            }
        }

        if ($this->option('json')) {
            $this->line(json_encode([
                'database' => DB::connection()->getDatabaseName(),
                'generated_at' => now()->toIso8601String(),
                'rows' => $rows,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->info('Database: '.DB::connection()->getDatabaseName());
        $this->table(['table', 'column', 'total_rows', 'non_empty'], $rows);

        return self::SUCCESS;
    }
}