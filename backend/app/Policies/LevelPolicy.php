<?php

namespace App\Policies;

use App\Models\Level;
use App\Models\User;
use App\Support\RoleHelper;

class LevelPolicy
{
    public function create(User $user): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function update(User $user, Level $level): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function delete(User $user, Level $level): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function bulkDelete(User $user): bool
    {
        return RoleHelper::isAdmin($user);
    }
}
