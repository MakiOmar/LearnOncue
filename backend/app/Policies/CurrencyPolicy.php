<?php

namespace App\Policies;

use App\Models\Currency;
use App\Models\User;
use App\Support\RoleHelper;

class CurrencyPolicy
{
    public function create(User $user): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function update(User $user, Currency $currency): bool
    {
        return RoleHelper::isAdmin($user);
    }

    public function delete(User $user, Currency $currency): bool
    {
        return RoleHelper::isAdmin($user);
    }
}
