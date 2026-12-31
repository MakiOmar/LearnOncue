<?php

namespace App\Policies;

use App\Models\EducationalStage;
use App\Models\User;
use App\Support\RoleHelper;

class EducationalStagePolicy
{
    public function create(User $user): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function update(User $user, EducationalStage $educationalStage): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function delete(User $user, EducationalStage $educationalStage): bool
    {
        return RoleHelper::isAdmin($user);
    }
}
