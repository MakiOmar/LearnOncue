<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;
use App\Support\RoleHelper;
use Illuminate\Database\Eloquent\Builder;

class StudentCatalogService
{
    public function __construct(private AcademicYearService $years)
    {
    }

    public function shouldScope(?User $user): bool
    {
        return RoleHelper::isStudent($user);
    }

    public function hasCompleteProfile(?User $user): bool
    {
        if (! RoleHelper::isStudent($user)) {
            return true;
        }

        $year = $this->years->current();

        return $user?->educational_stage_id
            && $user?->level_id
            && $year
            && $user->level_confirmed_year === $year;
    }

    public function studentMatchesCourse(?User $user, Course $course): bool
    {
        if (! RoleHelper::isStudent($user)) {
            return true;
        }

        if (! $this->hasCompleteProfile($user)) {
            return false;
        }

        return (int) $user->educational_stage_id === (int) $course->educational_stage_id
            && (int) $user->level_id === (int) $course->level_id;
    }

    public function applyStudentScope(Builder $query, ?User $user): Builder
    {
        if (! $this->shouldScope($user)) {
            return $query;
        }

        if (! $this->hasCompleteProfile($user)) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('educational_stage_id', $user->educational_stage_id)
            ->where('level_id', $user->level_id);
    }
}
