<?php

namespace App\Actions\Subjects;

use App\Models\Subject;
use Illuminate\Support\Facades\DB;

class BulkSubjectOperations
{
    public function __construct(
        private readonly DeleteSubjects $deleteSubjects,
    ) {}

    /**
     * @param  list<int>  $ids
     * @return array{blocked: ?Subject, affected_count: int}
     */
    public function handle(string $action, array $ids): array
    {
        if ($action === 'delete') {
            $result = $this->deleteSubjects->handle($ids);

            return [
                'blocked' => $result['blocked'],
                'affected_count' => $result['deleted_count'],
            ];
        }

        return DB::transaction(function () use ($action, $ids) {
            $count = Subject::query()->whereIn('id', $ids)->update([
                'is_active' => $action === 'activate',
            ]);

            return ['blocked' => null, 'affected_count' => $count];
        });
    }
}
