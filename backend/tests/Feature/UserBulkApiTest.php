<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class UserBulkApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_admin_can_bulk_update_export_and_import_on_the_same_paths(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student', ['name' => 'Export Student', 'email' => 'export-student@example.test']);
        $student->createToken('test');

        Sanctum::actingAs($admin);
        $this->postJson('/api/users/bulk-operations', [
            'action' => 'deactivate',
            'user_ids' => [$student->id, $admin->id],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.affected_count', 1);
        $this->assertFalse($student->fresh()->is_active);
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertSame(0, $student->tokens()->count());

        $this->postJson('/api/users/bulk-operations', [
            'action' => 'delete',
            'user_ids' => [$student->id, $admin->id],
        ])->assertStatus(422);

        $body = $this->get('/api/users/export?filters[role]=student')->assertOk()->streamedContent();
        $this->assertStringContainsString('export-student@example.test', $body);

        $file = UploadedFile::fake()->createWithContent(
            'users.csv',
            "\xEF\xBB\xBFname,email,role,password,is_active,email_verified\nImported,imported-bulk@example.test,student,password123,1,1\n"
        );
        $this->post('/api/users/import', ['file' => $file], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.imported_count', 1);
        $this->assertNotNull(User::where('email', 'imported-bulk@example.test')->first());
    }

    public function test_teachers_and_students_cannot_run_user_bulk_import_or_export(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $file = UploadedFile::fake()->createWithContent(
            'users.csv',
            "\xEF\xBB\xBFname,email,role,password\nBlocked,blocked@example.test,student,password123\n"
        );

        Sanctum::actingAs($teacher);
        $this->postJson('/api/users/bulk-operations', [
            'action' => 'activate',
            'user_ids' => [$student->id],
        ])->assertForbidden();
        $this->get('/api/users/export')->assertForbidden();
        $this->post('/api/users/import', ['file' => $file], ['Accept' => 'application/json'])->assertForbidden();

        Sanctum::actingAs($student);
        $this->postJson('/api/users/bulk-operations', [
            'action' => 'activate',
            'user_ids' => [$student->id],
        ])->assertForbidden();
        $this->get('/api/users/export')->assertForbidden();
        $this->post('/api/users/import', ['file' => $file], ['Accept' => 'application/json'])->assertForbidden();

        $this->assertNull(User::where('email', 'blocked@example.test')->first());
    }

    public function test_importer_refuses_to_change_the_supplied_actor_account(): void
    {
        $admin = $this->makeUser('admin', ['email' => 'actor-admin@example.test', 'role' => 'admin']);
        $file = UploadedFile::fake()->createWithContent(
            'users.csv',
            "\xEF\xBB\xBFname,email,role,password,is_active,email_verified\nActor,actor-admin@example.test,student,password123,1,1\n"
        );

        $result = app(\App\Services\UserCsvImporter::class)->import($file, true, $admin);

        $this->assertSame(1, $result['failed_count']);
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertStringContainsString(
            (string) \App\Http\Middleware\SetValidationLocale::message('cannot_change_own_account'),
            (string) $result['errors'][0]['message']
        );
    }
}
