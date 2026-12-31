<?php

namespace App\Policies;

use App\Models\Subject;
use App\Models\User;
use App\Support\RoleHelper;

class SubjectPolicy
{
    public function create(User $user): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function update(User $user, Subject $subject): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function delete(User $user, Subject $subject): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function bulkDelete(User $user): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function bulkUpdate(User $user): bool
    {
        return RoleHelper::isAdmin($user);
    }
}
