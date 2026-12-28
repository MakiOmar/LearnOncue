<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_login_logout_and_inactive(): void
    {
        $user = $this->makeUser('student', ['email' => 'student@test.com']);
        $this->postJson('/api/auth/login', ['email' => 'student@test.com', 'password' => 'password'])->assertOk();
        $this->postJson('/api/auth/login', ['email' => 'student@test.com', 'password' => 'wrong'])->assertStatus(401);

        $user->update(['is_active' => false]);
        $this->postJson('/api/auth/login', ['email' => 'student@test.com', 'password' => 'password'])->assertStatus(403);

        $user->update(['is_active' => true]);
        Sanctum::actingAs($user);
        $this->postJson('/api/auth/logout')->assertOk();
    }

    public function test_profile_and_password_change(): void
    {
        $this->getJson('/api/auth/profile')->assertStatus(401);
        $user = $this->makeUser('student');
        Sanctum::actingAs($user);
        $this->getJson('/api/auth/profile')->assertOk()->assertJsonPath('data.user.email', $user->email);
        $this->putJson('/api/auth/profile', ['name' => 'اسم جديد', 'phone' => '0100', 'role' => 'admin'])->assertOk();
        $this->assertSame('student', $user->fresh()->role);
        $this->assertSame('اسم جديد', $user->fresh()->name);

        $this->postJson('/api/auth/change-password', [
            'current_password' => 'bad',
            'new_password' => 'password123',
            'new_password_confirmation' => 'password123',
        ])->assertStatus(400);

        $this->postJson('/api/auth/change-password', [
            'current_password' => 'password',
            'new_password' => 'password123',
            'new_password_confirmation' => 'password123',
        ])->assertOk();
        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }

    public function test_password_reset_flow(): void
    {
        $user = $this->makeUser('student', ['email' => 'reset@test.com']);
        $token = Password::createToken($user);
        $this->postJson('/api/auth/verify-reset-token', ['email' => $user->email, 'token' => $token])->assertOk();
        $this->postJson('/api/auth/verify-reset-token', ['email' => $user->email, 'token' => 'bad'])->assertStatus(400);
        $this->postJson('/api/auth/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertOk();
        $this->postJson('/api/auth/reset-password', [
            'email' => $user->email,
            'token' => 'expired',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertStatus(400);
        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();
    }

    public function test_registration_roles(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Student',
            'email' => 's1@test.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'student',
        ])->assertCreated();

        $this->postJson('/api/auth/register', [
            'name' => 'Teacher',
            'email' => 't1@test.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'teacher',
        ])->assertCreated();
        $this->assertSame('pending', User::where('email', 't1@test.com')->value('approval_status'));

        foreach (['admin', 'platform_admin', 'school_admin', 'parent'] as $role) {
            $this->postJson('/api/auth/register', [
                'name' => 'Nope',
                'email' => $role.'@test.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => $role,
            ])->assertStatus(422);
        }

        $this->postJson('/api/auth/register', [
            'name' => 'Student',
            'email' => 'school@test.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'student',
            'school_id' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('school_id');
    }

    public function test_authenticated_user_payload_omits_school(): void
    {
        $user = $this->makeUser('student');
        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonMissingPath('data.user.school')
            ->assertJsonMissingPath('data.user.school_id');

        $this->getJson('/api/auth/profile')
            ->assertOk()
            ->assertJsonMissingPath('data.user.school')
            ->assertJsonMissingPath('data.user.school_id');
    }
}
