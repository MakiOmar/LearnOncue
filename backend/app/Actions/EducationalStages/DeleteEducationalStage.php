<?php

namespace App\Actions\EducationalStages;

use App\Models\Course;
use App\Models\EducationalStage;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;

class DeleteEducationalStage
{
    /**
     * @return array{name: string, deleted_related_data: list<string>}|null Null when courses would be cascaded away.
     */
    public function handle(EducationalStage $stage): ?array
    {
        return DB::transaction(function () use ($stage) {
            if ($this->cascadesToCourses($stage)) {
                return null;
            }

            $stageName = $stage->name;
            $deletedCounts = [];

            $contentCount = $stage->content()->count();
            if ($contentCount > 0) {
                $stage->content()->delete();
                $deletedCounts[] = api_message('educational_stage_deleted_content_items', ['count' => $contentCount]);
            }

            $subjectsCount = $stage->subjects()->count();
            if ($subjectsCount > 0) {
                $stage->subjects()->delete();
                $deletedCounts[] = api_message('educational_stage_deleted_subjects', ['count' => $subjectsCount]);
            }

            $userStageCount = $stage->userEducationalStages()->count();
            if ($userStageCount > 0) {
                $stage->userEducationalStages()->delete();
                $deletedCounts[] = api_message('educational_stage_deleted_user_stage_associations', ['count' => $userStageCount]);
            }

            $pathsCount = $stage->educationalPaths()->count();
            if ($pathsCount > 0) {
                $stage->educationalPaths()->delete();
                $deletedCounts[] = api_message('educational_stage_deleted_paths', ['count' => $pathsCount]);
            }

            $semestersCount = $stage->semesters()->count();
            if ($semestersCount > 0) {
                $stage->semesters()->delete();
                $deletedCounts[] = api_message('educational_stage_deleted_semesters', ['count' => $semestersCount]);
            }

            $usersCount = $stage->users()->count();
            if ($usersCount > 0) {
                $stage->users()->update(['educational_stage_id' => null]);
                $deletedCounts[] = api_message('educational_stage_deleted_updated_users', ['count' => $usersCount]);
            }

            $stage->delete();

            return [
                'name' => $stageName,
                'deleted_related_data' => $deletedCounts,
            ];
        });
    }
    private function cascadesToCourses(EducationalStage $stage): bool
    {
        $subjects = Subject::query()->select('id')->where(fn ($q) => $q
            ->where('educational_stage_id', $stage->id)
            ->orWhereIn('path_id', $stage->educationalPaths()->select('id'))
            ->orWhereIn('semester_id', $stage->semesters()->select('id')));

        return Course::query()
            ->where('educational_stage_id', $stage->id)
            ->orWhereIn('level_id', $stage->levels()->select('id'))
            ->orWhereIn('subject_id', $subjects)
            ->exists();
    }
}
