<?php

namespace App\Policies;

use App\Models\User;
use App\Support\RoleHelper;

class UserPolicy
{
    public function changePassword(User $user, User $target): bool
    {
        return RoleHelper::isAdmin($user);
    }
}
