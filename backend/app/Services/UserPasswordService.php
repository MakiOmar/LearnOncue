<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class UserPasswordService
{
    /**
     * Replaces the user's password and signs them out everywhere. When admins
     * change their own password, the session they are using stays signed in.
     */
    public function change(User $user, string $password, User $actor): void
    {
        $current = $actor->is($user) ? $actor->currentAccessToken() : null;

        DB::transaction(function () use ($user, $password, $current) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            $user->tokens()
                ->when($current instanceof PersonalAccessToken, fn ($tokens) => $tokens->whereKeyNot($current->getKey()))
                ->delete();

            Password::broker()->deleteToken($user);
        });

        Log::info('User password changed by admin', ['user_id' => $user->id, 'changed_by' => $actor->id]);
    }
}
