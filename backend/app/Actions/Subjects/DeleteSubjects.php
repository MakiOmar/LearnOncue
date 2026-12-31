<?php

namespace App\Actions\Subjects;

use App\Models\Subject;
use Illuminate\Support\Facades\DB;

class DeleteSubjects
{
    /**
     * @param  list<int>  $ids
     * @return array{blocked: ?Subject, deleted_count: int}
     */
    public function handle(array $ids): array
    {
        return DB::transaction(function () use ($ids) {
            $blocked = Subject::query()
                ->whereIn('id', $ids)
                ->where(function ($query) {
                    $query->whereHas('content')->orWhereHas('courses');
                })
                ->first();

            if ($blocked) {
                return ['blocked' => $blocked, 'deleted_count' => 0];
            }

            return [
                'blocked' => null,
                'deleted_count' => Subject::query()->whereIn('id', $ids)->delete(),
            ];
        });
    }
}
