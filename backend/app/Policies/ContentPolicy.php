<?php

namespace App\Policies;

use App\Models\Content;
use App\Models\User;
use App\Support\RoleHelper;

class ContentPolicy
{
    public function create(User $user): bool
    {
        return RoleHelper::isAdmin($user) || RoleHelper::isTeacher($user);
    }

    public function update(User $user, Content $content): bool
    {
        return RoleHelper::isAdmin($user)
            || (RoleHelper::isTeacher($user) && (int) $content->teacher_id === (int) $user->id);
    }

    public function delete(User $user, Content $content): bool
    {
        return $this->update($user, $content);
    }
}
