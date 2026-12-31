<?php

namespace Tests\Feature;

use App\Jobs\ProcessMediaImageJob;
use App\Models\Content;
use App\Models\Course;
use App\Models\EducationalPath;
use App\Models\Media;
use App\Models\User;
use App\Support\SvgSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class CourseContentMediaTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->admin = $this->makeUser('admin');
        $this->teacher = $this->makeUser('teacher');
        Sanctum::actingAs($this->admin);
    }

    private function upload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'media');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_course_bulk_operations_update_and_delete(): void
    {
        $first = $this->makeCourse($this->teacher, ['status' => 'draft', 'published_at' => null]);
        $second = $this->makeCourse($this->teacher);
        $ids = [$first->id, $second->id];

        $this->postJson('/api/courses/bulk-operations', ['action' => 'publish', 'course_ids' => $ids])
            ->assertOk()->assertJsonPath('data.affected_count', 2);
        $this->assertSame('published', $first->fresh()->status);
        $this->assertNotNull($first->fresh()->published_at);

        $this->postJson('/api/courses/bulk-operations', ['action' => 'feature', 'course_ids' => $ids])->assertOk();
        $this->assertTrue((bool) $second->fresh()->is_featured);

        $this->postJson('/api/courses/bulk-operations', ['action' => 'archive', 'course_ids' => $ids])->assertOk();
        $this->assertSame('archived', $first->fresh()->status);

        $this->postJson('/api/courses/bulk-operations', ['action' => 'delete', 'course_ids' => $ids])->assertOk();
        $this->assertSame(0, Course::whereIn('id', $ids)->count());
    }

    public function test_course_bulk_operations_validate_and_authorize(): void
    {
        $own = $this->makeCourse($this->teacher);
        $other = $this->makeCourse($this->makeUser('teacher'));

        $this->postJson('/api/courses/bulk-operations', ['action' => 'explode', 'course_ids' => []])
            ->assertStatus(422)->assertJsonValidationErrors(['action', 'course_ids']);

        Sanctum::actingAs($this->teacher);
        $this->postJson('/api/courses/bulk-operations', ['action' => 'delete', 'course_ids' => [$own->id, $other->id]])->assertForbidden();
        $this->assertNotNull($own->fresh());
        $this->postJson('/api/courses/bulk-operations', ['action' => 'feature', 'course_ids' => [$own->id]])->assertForbidden();
        $this->postJson('/api/courses/bulk-operations', ['action' => 'unpublish', 'course_ids' => [$own->id]])->assertOk();

        Sanctum::actingAs($this->makeUser('student'));
        $this->postJson('/api/courses/bulk-operations', ['action' => 'delete', 'course_ids' => [$own->id]])->assertForbidden();
    }

    public function test_course_detail_includes_educational_paths_and_enrolled_route_works(): void
    {
        $tax = $this->taxonomy();
        $path = EducationalPath::create(['name' => 'علمي', 'educational_stage_id' => $tax['stage']->id]);
        $path->translations()->create(['locale' => 'ar', 'name' => 'علمي']);
        $path->translations()->create(['locale' => 'en', 'name' => 'Science']);
        $course = $this->makeCourse($this->teacher);
        $course->educationalPaths()->attach($path->id, ['is_required' => false, 'sort_order' => 0]);

        $this->getJson("/api/courses/{$course->id}")->assertOk()->assertJsonPath('data.educational_paths.0.id', $path->id);
        $this->getJson('/api/courses/enrolled')->assertOk();
    }

    public function test_course_accepts_empty_duration(): void
    {
        $id = $this->postJson('/api/courses', $this->coursePayload($this->teacher, ['duration_hours' => null]))
            ->assertCreated()->json('data.id');
        $this->putJson("/api/courses/{$id}", ['duration_hours' => null])->assertOk();
        $this->assertSame(0, (int) Course::find($id)->duration_hours);
    }

    public function test_content_create_update_and_search_use_table_columns(): void
    {
        $tax = $this->taxonomy();
        $id = $this->postJson('/api/content', [
            'translations' => [
                'ar' => ['title' => 'مقدمة الجبر'],
                'en' => ['title' => 'Intro to algebra'],
            ],
            'subject_id' => $tax['subject']->id,
            'educational_stage_id' => $tax['stage']->id,
            'teacher_id' => $this->teacher->id,
            'video_url' => 'https://example.test/video',
            'duration' => 600,
            'status' => 'published',
        ])->assertCreated()->assertJsonPath('data.teacher_id', $this->teacher->id)->json('data.id');

        $this->putJson("/api/content/{$id}", ['translations' => ['en' => ['title' => 'Algebra basics']], 'duration' => 900])->assertOk();
        $this->assertSame(900, Content::find($id)->duration);
        $this->getJson('/api/content/search?q=Algebra&locale=en')->assertOk()->assertJsonPath('data.data.0.id', $id);

        $this->postJson('/api/content', ['video_url' => 'javascript:alert(1)'])
            ->assertStatus(422)->assertJsonValidationErrors(['translations', 'subject_id', 'educational_stage_id', 'video_url']);
    }

    public function test_teacher_cannot_assign_content_to_someone_else(): void
    {
        $tax = $this->taxonomy();
        Sanctum::actingAs($this->teacher);
        $id = $this->postJson('/api/content', [
            'translations' => ['ar' => ['title' => 'محتوى']],
            'subject_id' => $tax['subject']->id,
            'educational_stage_id' => $tax['stage']->id,
            'teacher_id' => $this->admin->id,
        ])->assertCreated()->json('data.id');
        $this->putJson("/api/content/{$id}", ['teacher_id' => $this->admin->id])->assertOk();

        $this->assertSame($this->teacher->id, (int) Content::find($id)->teacher_id);
    }

    public function test_svg_uploads_are_sanitized(): void
    {
        Storage::fake('public');
        $svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10" onload="alert(1)">'
            .'<script>alert(1)</script><foreignObject><div>x</div></foreignObject>'
            .'<defs><linearGradient id="g"><stop offset="0" stop-color="#fff"/></linearGradient></defs>'
            .'<rect width="10" height="10" fill="url(#g)" onclick="x()"/>'
            .'<use xlink:href="https://evil.test/a.svg#x"/><use href="#g"/>'
            .'<circle r="2" style="fill:url(https://evil.test/x)"/></svg>';

        $id = $this->post('/api/media/upload', ['file' => $this->upload('logo.svg', $svg)], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.mime_type', 'image/svg+xml')->json('data.id');

        $stored = Storage::disk('public')->get(Media::find($id)->file_path);
        foreach (['script', 'onload', 'onclick', 'foreignObject', 'evil.test'] as $unsafe) {
            $this->assertStringNotContainsString($unsafe, $stored);
        }
        $this->assertStringContainsString('fill="url(#g)"', $stored);
        $this->assertStringContainsString('href="#g"', $stored);
    }

    public function test_invalid_svg_and_mismatched_extensions_are_rejected(): void
    {
        Storage::fake('public');
        $json = ['Accept' => 'application/json'];

        $this->post('/api/media/upload', ['file' => $this->upload('bad.svg', '<svg><g></svg>')], $json)->assertStatus(422);
        $this->post('/api/media/upload', ['file' => $this->upload('page.html', 'plain text')], $json)->assertStatus(422);
        $this->post('/api/media/upload', ['file' => $this->upload('fake.pdf', 'plain text')], $json)->assertStatus(422);
        $this->post('/api/media/upload', ['file' => $this->upload('notes.txt', 'plain text')], $json)->assertCreated();

        $this->expectException(\InvalidArgumentException::class);
        SvgSanitizer::sanitize('<!DOCTYPE svg [<!ENTITY x "y">]><svg>&x;</svg>');
    }

    public function test_image_upload_queues_resizing_when_enabled(): void
    {
        Storage::fake('public');
        config(['media.queue_image_processing' => true]);
        Queue::fake();

        $this->post('/api/media/upload', [], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('file');

        Sanctum::actingAs($this->makeUser('student'));
        $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('student.png')], ['Accept' => 'application/json'])
            ->assertForbidden();

        Sanctum::actingAs($this->admin);
        $id = $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('queued.png', 400, 300)], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');

        Queue::assertPushed(ProcessMediaImageJob::class, fn (ProcessMediaImageJob $job) => $job->mediaId === $id);
        $media = Media::find($id);
        $this->assertNull($media->width);
        $this->assertNull($media->sizes);
        Storage::disk('public')->assertExists($media->file_path);
    }

    public function test_image_upload_resizes_inline_when_queueing_is_disabled(): void
    {
        Storage::fake('public');
        config(['media.queue_image_processing' => false]);
        Queue::fake();

        $id = $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('inline.png', 400, 300)], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.width', 400)->json('data.id');

        Queue::assertNotPushed(ProcessMediaImageJob::class);
        $media = Media::find($id);
        $this->assertSame(400, $media->width);
        $this->assertSame(300, $media->height);
        $this->assertNotEmpty($media->sizes['thumbnail'] ?? null);
        Storage::disk('public')->assertExists($media->sizes['thumbnail']);
    }

    public function test_sync_queue_finishes_image_resizing_before_upload_returns(): void
    {
        Storage::fake('public');
        config(['media.queue_image_processing' => true]);

        $id = $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('sync.png', 400, 300)], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.width', 400)->json('data.id');

        $media = Media::find($id);
        $this->assertSame(300, $media->height);
        $this->assertNotEmpty($media->sizes['thumbnail'] ?? null);
        Storage::disk('public')->assertExists($media->sizes['thumbnail']);
    }

    public function test_svg_and_text_uploads_do_not_queue_image_resizing(): void
    {
        Storage::fake('public');
        config(['media.queue_image_processing' => true]);
        Queue::fake();

        $this->post('/api/media/upload', ['file' => $this->upload('icon.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 8 8"><rect width="8" height="8"/></svg>')], ['Accept' => 'application/json'])
            ->assertCreated();
        $this->post('/api/media/upload', ['file' => $this->upload('notes.txt', 'plain text')], ['Accept' => 'application/json'])
            ->assertCreated();

        Queue::assertNotPushed(ProcessMediaImageJob::class);
    }

    public function test_image_job_noops_when_media_is_missing(): void
    {
        (new ProcessMediaImageJob(999999))->handle(app(\App\Services\MediaService::class));
        $this->assertNull(Media::find(999999));
    }

    public function test_media_statistics_and_bulk_delete_ownership(): void
    {
        Storage::fake('public');
        $id = $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');
        $this->getJson('/api/media/statistics')->assertOk()->assertJsonPath('data.total_media', 1);

        Sanctum::actingAs($this->teacher);
        $this->postJson('/api/media/bulk-delete', ['ids' => [$id]])->assertNotFound();
        $this->assertNotNull(Media::find($id));

        $own = $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('own.png')], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');
        $this->postJson('/api/media/bulk-delete', ['ids' => []])->assertStatus(422)->assertJsonValidationErrors('ids');
        $this->postJson('/api/media/bulk-delete', ['ids' => range(1, 101)])->assertStatus(422)->assertJsonValidationErrors('ids');
        $this->postJson('/api/media/bulk-delete', ['ids' => [$own]])->assertOk()->assertJsonPath('data.deleted', 1);
        $this->assertNull(Media::find($own));
    }

    public function test_media_move_folders_and_statistics_respect_ownership(): void
    {
        Storage::fake('public');
        $adminMedia = $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('admin.png')], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');
        $adminFolder = $this->postJson('/api/media/folders', ['name' => 'Admin folder'])->assertCreated()->json('data.id');

        Sanctum::actingAs($this->teacher);
        $own = $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('own.png')], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');
        $ownFolder = $this->postJson('/api/media/folders', ['name' => 'Teacher folder'])->assertCreated()->json('data.id');

        $this->getJson('/api/media/statistics')->assertOk()->assertJsonPath('data.total_media', 1);
        $this->postJson('/api/media/move-to-folder', ['media_ids' => [], 'folder_id' => $ownFolder])
            ->assertStatus(422)->assertJsonValidationErrors('media_ids');
        $this->postJson('/api/media/move-to-folder', ['media_ids' => range(1, 101), 'folder_id' => $ownFolder])
            ->assertStatus(422)->assertJsonValidationErrors('media_ids');
        $this->postJson('/api/media/move-to-folder', ['media_ids' => [$adminMedia], 'folder_id' => $ownFolder])->assertNotFound();
        $this->assertNull(Media::find($adminMedia)->folder_id);

        $this->postJson('/api/media/move-to-folder', ['media_ids' => [$own], 'folder_id' => $adminFolder])->assertNotFound();
        $this->postJson('/api/media/move-to-folder', ['media_ids' => [$own], 'folder_id' => $ownFolder])
            ->assertOk()->assertJsonPath('data.moved', 1);
        $this->assertSame($ownFolder, (int) Media::find($own)->folder_id);

        $this->putJson('/api/media/folders/'.$adminFolder, ['name' => 'Hacked'])->assertNotFound();
        $this->deleteJson('/api/media/folders/'.$adminFolder)->assertNotFound();
        $this->putJson('/api/media/folders/'.$ownFolder, ['name' => 'Renamed'])->assertOk();

        Sanctum::actingAs($this->makeUser('student'));
        $this->getJson('/api/media')->assertForbidden();
        $this->getJson('/api/media/statistics')->assertForbidden();
        $this->postJson('/api/media/move-to-folder', ['media_ids' => [$own], 'folder_id' => $ownFolder])->assertForbidden();

        Sanctum::actingAs($this->admin);
        $this->getJson('/api/media/statistics')->assertOk()->assertJsonPath('data.total_media', 2);
    }

    public function test_media_update_destination_folder_respects_ownership(): void
    {
        Storage::fake('public');
        $adminFolder = $this->postJson('/api/media/folders', ['name' => 'Admin update folder'])->assertCreated()->json('data.id');
        $adminMedia = $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('admin-update.png')], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');

        Sanctum::actingAs($this->teacher);
        $own = $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('own-update.png')], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');
        $ownFolder = $this->postJson('/api/media/folders', ['name' => 'Teacher update folder'])->assertCreated()->json('data.id');

        $this->putJson('/api/media/'.$adminMedia, ['title' => 'Stolen', 'folder_id' => $ownFolder])->assertNotFound();
        $this->assertSame('admin-update', Media::find($adminMedia)->title);

        $this->putJson('/api/media/'.$own, ['title' => 'Moved sideways', 'folder_id' => $adminFolder])->assertNotFound();
        $this->assertNull(Media::find($own)->folder_id);
        $this->assertSame('own-update', Media::find($own)->title);

        $this->putJson('/api/media/'.$own, ['folder_id' => 999999])->assertStatus(422)->assertJsonValidationErrors('folder_id');

        $this->putJson('/api/media/'.$own, ['title' => 'In own folder', 'folder_id' => $ownFolder])
            ->assertOk()->assertJsonPath('data.folder_id', $ownFolder);
        $this->assertSame($ownFolder, (int) Media::find($own)->folder_id);

        $this->putJson('/api/media/'.$own, ['title' => 'Uncategorized', 'folder_id' => null])
            ->assertOk()->assertJsonPath('data.folder_id', null);
        $this->assertNull(Media::find($own)->folder_id);

        Sanctum::actingAs($this->makeUser('student'));
        $this->putJson('/api/media/'.$own, ['title' => 'Student edit', 'folder_id' => $ownFolder])->assertForbidden();

        Sanctum::actingAs($this->admin);
        $this->putJson('/api/media/'.$adminMedia, ['folder_id' => $adminFolder])
            ->assertOk()->assertJsonPath('data.folder_id', $adminFolder);
        $this->assertSame($adminFolder, (int) Media::find($adminMedia)->folder_id);
    }

    public function test_media_upload_destination_folder_respects_ownership(): void
    {
        Storage::fake('public');
        $adminFolder = $this->postJson('/api/media/folders', ['name' => 'Admin upload folder'])->assertCreated()->json('data.id');

        Sanctum::actingAs($this->teacher);
        $ownFolder = $this->postJson('/api/media/folders', ['name' => 'Teacher upload folder'])->assertCreated()->json('data.id');

        $this->post('/api/media/upload', [
            'file' => UploadedFile::fake()->image('into-admin.png'),
            'folder_id' => $adminFolder,
        ], ['Accept' => 'application/json'])->assertNotFound();
        $this->assertSame(0, Media::count());

        $this->post('/api/media/upload', [
            'file' => UploadedFile::fake()->image('missing-folder.png'),
            'folder_id' => 999999,
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('folder_id');

        $ownId = $this->post('/api/media/upload', [
            'file' => UploadedFile::fake()->image('into-own.png'),
            'folder_id' => $ownFolder,
        ], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');
        $this->assertSame($ownFolder, (int) Media::find($ownId)->folder_id);

        $uncategorizedId = $this->post('/api/media/upload', [
            'file' => UploadedFile::fake()->image('uncategorized.png'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');
        $this->assertNull(Media::find($uncategorizedId)->folder_id);

        Sanctum::actingAs($this->makeUser('student'));
        $this->post('/api/media/upload', [
            'file' => UploadedFile::fake()->image('student.png'),
            'folder_id' => $ownFolder,
        ], ['Accept' => 'application/json'])->assertForbidden();
        $this->assertSame(2, Media::count());

        Sanctum::actingAs($this->admin);
        $adminId = $this->post('/api/media/upload', [
            'file' => UploadedFile::fake()->image('admin-into-teacher.png'),
            'folder_id' => $ownFolder,
        ], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');
        $this->assertSame($ownFolder, (int) Media::find($adminId)->folder_id);
    }
}
