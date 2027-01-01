<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class FormRequestWriteValidationTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_setup_settings_and_media_writes_validate_and_authorize(): void
    {
        $this->postJson('/api/setup', [
            'admin_name' => 'Admin',
        ])->assertStatus(422)->assertJsonValidationErrors(['admin_email', 'admin_password', 'translations']);

        $this->seedWorld();
        $admin = $this->makeUser('admin');
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');

        Sanctum::actingAs($teacher);
        $this->putJson('/api/settings', [
            'primary_color' => '#112233',
        ])->assertForbidden();

        Sanctum::actingAs($admin);
        $this->putJson('/api/settings', [
            'logo_height_desktop' => 8,
        ])->assertStatus(422)->assertJsonValidationErrors('logo_height_desktop');
        $this->putJson('/api/settings', [
            'primary_color' => '#112233',
        ])->assertOk()->assertJsonPath('data.primary_color', '#112233');

        Sanctum::actingAs($student);
        $this->post('/api/media/upload', [
            'file' => UploadedFile::fake()->image('student.jpg'),
        ], ['Accept' => 'application/json'])->assertForbidden();

        $pending = $this->makeUser('teacher', ['approval_status' => 'pending']);
        Sanctum::actingAs($pending);
        $this->post('/api/media/upload', [
            'file' => UploadedFile::fake()->image('pending.jpg'),
        ], ['Accept' => 'application/json'])->assertForbidden();

        Sanctum::actingAs($teacher);
        $this->post('/api/media/upload', [], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
        $created = $this->post('/api/media/upload', [
            'file' => UploadedFile::fake()->image('teacher.jpg'),
            'title' => 'Form request upload',
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->putJson('/api/media/'.$created->json('data.id'), [
            'folder_id' => 999999,
        ])->assertStatus(422)->assertJsonValidationErrors('folder_id');
    }

    public function test_auth_register_and_language_writes_use_form_requests(): void
    {
        $this->seedWorld();

        $this->postJson('/api/auth/register', [
            'name' => 'New Student',
            'email' => 'not-an-email',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'student',
        ])->assertStatus(422)->assertJsonValidationErrors('email');

        $this->postJson('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);

        Sanctum::actingAs($this->makeUser('teacher'));
        $this->postJson('/api/languages', [
            'code' => 'fr',
            'name' => 'French',
            'native_name' => 'Francais',
        ])->assertForbidden();

        Sanctum::actingAs($this->makeUser('admin'));
        $this->postJson('/api/languages', [
            'name' => 'French',
        ])->assertStatus(422)->assertJsonValidationErrors(['code', 'native_name']);
        $this->postJson('/api/languages', [
            'code' => 'fr',
            'name' => 'French',
            'native_name' => 'Francais',
        ])->assertCreated();

        $quizTeacher = $this->makeUser('teacher');
        $course = $this->makeCourse($quizTeacher);
        $quiz = $this->makeQuiz($course);
        Sanctum::actingAs($quizTeacher);
        $this->postJson('/api/quiz-questions/999999/options', [
            'translations' => ['ar' => ['option_text' => 'خيار']],
            'is_correct' => true,
            'order_index' => 1,
        ])->assertNotFound();
        $this->putJson('/api/quiz-questions/options/999999', [
            'translations' => ['ar' => ['option_text' => 'خيار']],
            'is_correct' => true,
            'order_index' => 1,
        ])->assertNotFound();
        $this->postJson('/api/quizzes/'.$quiz->id.'/questions', [
            'type' => 'essay',
        ])->assertStatus(422)->assertJsonValidationErrors(['points', 'order_index']);
    }
}
