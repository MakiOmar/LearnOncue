<?php

namespace App\Policies;

use App\Models\SchoolType;
use App\Models\User;
use App\Support\RoleHelper;

class SchoolTypePolicy
{
    public function create(User $user): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function update(User $user, SchoolType $schoolType): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function delete(User $user, SchoolType $schoolType): bool
    {
        return RoleHelper::isAdmin($user);
    }
}
