<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\SchoolType;
use App\Models\User;
use App\Support\RoleNormalizer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class SchoolTenancyRemovalTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_migrated_schema_has_no_school_tenancy(): void
    {
        $this->assertFalse(Schema::hasTable('schools'));
        $this->assertFalse(Schema::hasTable('school_translations'));
        $this->assertFalse(Schema::hasColumn('users', 'school_id'));
        $this->assertFalse(Schema::hasColumn('content', 'school_id'));
        $this->assertTrue(Schema::hasTable('school_types'));
    }

    public function test_role_normalizer_maps_leftovers_and_keeps_teacher_approval(): void
    {
        $parent = $this->makeUser('student', ['email' => 'parent@example.test']);
        $moderator = $this->makeUser('student', ['email' => 'mod@example.test']);
        $teacher = $this->makeUser('teacher', [
            'email' => 'pending-teacher@example.test',
            'approval_status' => 'pending',
        ]);

        DB::table('users')->where('id', $parent->id)->update(['role' => 'parent', 'is_active' => true]);
        DB::table('users')->where('id', $moderator->id)->update(['role' => 'content_moderator', 'is_active' => true]);
        DB::table('users')->where('id', $teacher->id)->update(['role' => 'school_teacher', 'approval_status' => 'pending']);

        RoleNormalizer::run();

        $this->assertSame('student', $parent->fresh()->role);
        $this->assertFalse($parent->fresh()->is_active);
        $this->assertSame('student', $moderator->fresh()->role);
        $this->assertFalse($moderator->fresh()->is_active);
        $this->assertSame('teacher', $teacher->fresh()->role);
        $this->assertSame('pending', $teacher->fresh()->approval_status);
    }

    public function test_role_normalizer_aborts_on_unknown_roles(): void
    {
        $user = $this->makeUser('student');
        DB::table('users')->where('id', $user->id)->update(['role' => 'wizard']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown roles block the school migration: wizard');
        RoleNormalizer::run();
    }

    public function test_dropping_schools_keeps_users_and_content(): void
    {
        $teacher = $this->makeUser('teacher');
        $tax = $this->taxonomy();
        $schoolTypeId = SchoolType::query()->value('id');

        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('school_type_id')->constrained('school_types')->cascadeOnDelete();
            $table->timestamps();
        });
        Schema::create('school_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name')->nullable();
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
        });
        Schema::table('content', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->constrained('schools')->cascadeOnDelete();
        });

        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Demo School',
            'school_type_id' => $schoolTypeId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('users')->where('id', $teacher->id)->update(['school_id' => $schoolId, 'role' => 'parent', 'is_active' => true]);

        $content = Content::create([
            'title_ar' => 'محتوى',
            'subject_id' => $tax['subject']->id,
            'educational_stage_id' => $tax['stage']->id,
            'teacher_id' => $teacher->id,
            'status' => 'published',
        ]);
        DB::table('content')->where('id', $content->id)->update(['school_id' => $schoolId]);

        $userCount = User::count();
        $contentCount = Content::count();

        while (DB::transactionLevel() > 0) {
            DB::commit();
        }

        $migration = require database_path('migrations/2026_12_28_190000_remove_school_tenancy.php');
        $migration->up();

        $this->assertSame($userCount, User::count());
        $this->assertSame($contentCount, Content::count());
        $this->assertDatabaseHas('content', ['id' => $content->id, 'title_ar' => 'محتوى']);
        $this->assertSame('student', $teacher->fresh()->role);
        $this->assertFalse($teacher->fresh()->is_active);
        $this->assertFalse(Schema::hasTable('schools'));
        $this->assertFalse(Schema::hasColumn('users', 'school_id'));
        $this->assertFalse(Schema::hasColumn('content', 'school_id'));

        $this->expectException(RuntimeException::class);
        $migration->down();
    }

    public function test_admin_cannot_assign_legacy_roles_or_school_id(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->postJson('/api/users', [
            'name' => 'Legacy',
            'email' => 'legacy@example.test',
            'password' => 'password',
            'role' => 'school_admin',
        ])->assertUnprocessable()->assertJsonValidationErrors('role');

        $this->postJson('/api/users', [
            'name' => 'Schooled',
            'email' => 'schooled@example.test',
            'password' => 'password',
            'role' => 'student',
            'school_id' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('school_id');
    }
}
