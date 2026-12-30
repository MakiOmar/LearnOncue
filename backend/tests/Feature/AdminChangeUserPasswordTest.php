<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RoleHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class AdminChangeUserPasswordTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    private const PAYLOAD = ['password' => 'new-secret-123', 'password_confirmation' => 'new-secret-123'];

    private function change(User $user, array $payload = self::PAYLOAD)
    {
        return $this->putJson("/api/users/{$user->id}/password", $payload);
    }

    public function test_admin_can_change_the_password_of_every_role(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        foreach (RoleHelper::ASSIGNABLE_ROLES as $role) {
            $user = $this->makeUser($role);
            $user->createToken('test');
            $reset = Password::broker()->createToken($user);

            $this->change($user)->assertOk()->assertJsonPath('success', true)->assertJsonPath('data', null);

            $this->assertTrue(Hash::check('new-secret-123', $user->fresh()->password), $role);
            $this->assertSame(0, $user->tokens()->count());
            $this->assertFalse(Password::broker()->tokenExists($user, $reset));
        }
    }

    public function test_user_signs_in_with_the_new_password(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('student');
        $this->withToken($admin->createToken('test')->plainTextToken)->change($user)->assertOk();
        $this->withoutToken();
        $this->app['auth']->shouldUse('web');
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'new-secret-123'])->assertOk();
    }

    public function test_changing_own_password_keeps_only_the_current_session(): void
    {
        $admin = $this->makeUser('admin');
        $current = $admin->createToken('current');
        $admin->createToken('other');

        $this->withToken($current->plainTextToken)->change($admin)->assertOk();

        $this->assertSame([$current->accessToken->id], $admin->tokens()->pluck('id')->all());
    }

    public function test_invalid_passwords_are_rejected(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $user = $this->makeUser('student');

        $this->change($user, [])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->change($user, ['password' => 'short', 'password_confirmation' => 'short'])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->change($user, ['password' => 'new-secret-123', 'password_confirmation' => 'different-123'])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->putJson('/api/users/999999/password', self::PAYLOAD)->assertNotFound();

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_only_admins_can_change_passwords(): void
    {
        $target = $this->makeUser('admin');
        $this->change($target)->assertUnauthorized();

        foreach (['teacher', 'student'] as $role) {
            $actor = $this->makeUser($role);
            $this->assertFalse($actor->can('changePassword', $target));
            Sanctum::actingAs($actor);
            $this->change($target)->assertForbidden();
        }

        $this->assertTrue(Hash::check('password', $target->fresh()->password));
    }
}
