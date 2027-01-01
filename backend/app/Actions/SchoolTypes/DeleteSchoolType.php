<?php

namespace App\Actions\SchoolTypes;

use App\Models\SchoolType;

class DeleteSchoolType
{
    public function hasCourses(SchoolType $schoolType): bool
    {
        return $schoolType->courses()->exists();
    }

    public function handle(SchoolType $schoolType): bool
    {
        if ($schoolType->educationalStages()->exists() || $this->hasCourses($schoolType)) {
            return false;
        }

        $schoolType->delete();

        return true;
    }
}
