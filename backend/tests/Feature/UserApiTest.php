<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_admin_list_keeps_the_envelope_pagination_and_user_keys(): void
    {
        $this->seedWorld();
        $student = $this->makeUser('student');
        Sanctum::actingAs($this->makeUser('admin'));

        $response = $this->getJson('/api/users')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'current_page',
                    'data' => [
                        [
                            'id',
                            'name',
                            'email',
                            'role',
                            'is_active',
                        ],
                    ],
                    'per_page',
                    'total',
                ],
            ]);

        $row = collect($response->json('data.data'))->firstWhere('id', $student->id);
        $this->assertNotNull($row);
        $this->assertArrayNotHasKey('password', $row);
        $this->assertArrayNotHasKey('remember_token', $row);
        $this->assertArrayNotHasKey('data', $row);
        $this->assertArrayNotHasKey('meta', $response->json('data'));
    }

    public function test_admin_show_create_and_profile_keep_user_keys_without_secrets(): void
    {
        $this->seedWorld();
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');
        Sanctum::actingAs($admin);

        $show = $this->getJson('/api/users/'.$student->id)->assertOk();
        $show->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.email', $student->email);
        $this->assertArrayHasKey('educational_stages', $show->json('data'));
        $this->assertArrayNotHasKey('password', $show->json('data'));
        $this->assertArrayNotHasKey('data', $show->json('data'));

        $created = $this->postJson('/api/users', [
            'name' => 'طالب جديد',
            'email' => 'new-student@test.com',
            'password' => 'password123',
            'role' => 'student',
        ])->assertCreated();
        $created->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'new-student@test.com');
        $this->assertArrayNotHasKey('password', $created->json('data'));
        $this->assertArrayNotHasKey('data', $created->json('data'));

        Sanctum::actingAs($student);
        $profile = $this->getJson('/api/auth/profile')->assertOk();
        $profile->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $student->id);
        $this->assertArrayNotHasKey('password', $profile->json('data.user'));
        $this->assertArrayNotHasKey('data', $profile->json('data.user'));
    }

    public function test_user_create_and_update_reject_invalid_payloads(): void
    {
        $this->seedWorld();
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');
        Sanctum::actingAs($admin);

        $this->postJson('/api/users', [
            'name' => 'Missing email',
            'password' => 'password123',
            'role' => 'student',
        ])->assertStatus(422);

        $this->putJson('/api/users/'.$student->id, [
            'email' => 'not-an-email',
        ])->assertStatus(422);

        Sanctum::actingAs($student);
        $this->postJson('/api/users', [
            'name' => 'Blocked',
            'email' => 'blocked@test.com',
            'password' => 'password123',
            'role' => 'student',
        ])->assertForbidden();
    }
}
