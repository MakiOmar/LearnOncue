<?php

namespace App\Actions\SchoolTypes;

use App\Models\SchoolType;

class DeleteSchoolType
{
    public function handle(SchoolType $schoolType): bool
    {
        if ($schoolType->educationalStages()->exists()) {
            return false;
        }

        $schoolType->delete();

        return true;
    }
}
