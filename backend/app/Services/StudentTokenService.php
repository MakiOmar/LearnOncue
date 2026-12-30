<?php

namespace App\Services;

use App\Models\User;
use App\Support\RoleHelper;
use Laravel\Sanctum\NewAccessToken;

class StudentTokenService
{
    public function issue(User $user): NewAccessToken
    {
        if (RoleHelper::isStudent($user)) {
            $user->tokens()->delete();

            return $user->createToken('auth_token', ['*'], now()->addDays(7));
        }

        return $user->createToken('auth_token');
    }

    public function revokeAll(User $user): void
    {
        $user->tokens()->delete();
    }
}
