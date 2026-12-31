<?php

namespace App\Policies;

use App\Models\EducationalPath;
use App\Models\User;
use App\Support\RoleHelper;

class EducationalPathPolicy
{
    public function create(User $user): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function update(User $user, EducationalPath $educationalPath): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function delete(User $user, EducationalPath $educationalPath): bool
    {
        return RoleHelper::isAdmin($user);
    }
}
