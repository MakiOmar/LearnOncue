<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class UserTeacherReviewApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_admin_can_approve_and_reject_teachers_on_the_same_paths(): void
    {
        $admin = $this->makeUser('admin');
        $pending = $this->makeUser('teacher', ['approval_status' => 'pending', 'is_active' => false]);
        $other = $this->makeUser('teacher', ['approval_status' => 'pending']);
        $student = $this->makeUser('student');

        Sanctum::actingAs($admin);
        $this->postJson('/api/users/'.$pending->id.'/approve-teacher')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.approval_status', 'approved');
        $this->assertSame('approved', $pending->fresh()->approval_status);
        $this->assertTrue($pending->fresh()->is_active);

        $this->postJson('/api/users/'.$other->id.'/reject-teacher', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['rejection_reason']);
        $this->postJson('/api/users/'.$other->id.'/reject-teacher', [
            'rejection_reason' => 'Incomplete profile',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.approval_status', 'rejected');
        $this->assertSame('Incomplete profile', $other->fresh()->rejection_reason);

        $this->postJson('/api/users/'.$student->id.'/approve-teacher')
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->postJson('/api/users/bulk-review-teachers', [
            'action' => 'approve',
            'user_ids' => [$other->id],
        ])->assertOk()
            ->assertJsonPath('data.affected_count', 1);
        $this->assertSame('approved', $other->fresh()->approval_status);
        $this->assertNull($other->fresh()->rejection_reason);
    }

    public function test_teachers_and_students_cannot_review_teachers(): void
    {
        $teacher = $this->makeUser('teacher', ['approval_status' => 'pending']);
        $student = $this->makeUser('student');

        Sanctum::actingAs($teacher);
        $this->postJson('/api/users/'.$teacher->id.'/approve-teacher')->assertForbidden();
        $this->postJson('/api/users/'.$teacher->id.'/reject-teacher', [
            'rejection_reason' => 'No',
        ])->assertForbidden();
        $this->postJson('/api/users/bulk-review-teachers', [
            'action' => 'approve',
            'user_ids' => [$teacher->id],
        ])->assertForbidden();

        Sanctum::actingAs($student);
        $this->postJson('/api/users/'.$teacher->id.'/approve-teacher')->assertForbidden();
        $this->postJson('/api/users/'.$teacher->id.'/reject-teacher', [
            'rejection_reason' => 'No',
        ])->assertForbidden();
        $this->postJson('/api/users/bulk-review-teachers', [
            'action' => 'approve',
            'user_ids' => [$teacher->id],
        ])->assertForbidden();

        $this->assertSame('pending', $teacher->fresh()->approval_status);
    }
}
