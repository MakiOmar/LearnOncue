<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'approval_status',
        'language_preference',
        'educational_stage_id',
        'level_id',
        'level_confirmed_year',
        'school_id',
        'phone',
        'birth_date',
        'profile_image',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    // Relationships
    public function educationalStage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    // Many-to-many relationships for educational stages and subjects
    public function educationalStages()
    {
        return $this->belongsToMany(EducationalStage::class, 'user_educational_stages')
                    ->withPivot('is_current', 'is_teaching', 'sort_order')
                    ->withTimestamps();
    }

    public function schoolTypes()
    {
        return $this->belongsToMany(SchoolType::class, 'user_school_types')
                    ->withPivot('is_current', 'is_teaching', 'sort_order')
                    ->withTimestamps();
    }

    public function educationalPaths()
    {
        return $this->belongsToMany(EducationalPath::class, 'user_educational_paths')
                    ->withPivot('is_current', 'is_teaching', 'sort_order')
                    ->withTimestamps();
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'user_subjects')
                    ->withPivot('proficiency_level', 'is_teaching')
                    ->withTimestamps();
    }

    public function userEducationalStages(): HasMany
    {
        return $this->hasMany(UserEducationalStage::class);
    }

    public function userSemesters(): HasMany
    {
        return $this->hasMany(UserSemester::class);
    }

    public function userEducationalPaths(): HasMany
    {
        return $this->hasMany(UserEducationalPath::class);
    }

    public function userSubjects(): HasMany
    {
        return $this->hasMany(UserSubject::class);
    }

    public function content(): HasMany
    {
        return $this->hasMany(Content::class, 'teacher_id');
    }

    public function contentAccess(): HasMany
    {
        return $this->hasMany(ContentAccess::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function assignedContent(): HasMany
    {
        return $this->hasMany(ContentAccess::class, 'assigned_by');
    }

    // Course-related relationships
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function coursePurchases(): HasMany
    {
        return $this->hasMany(CoursePurchase::class);
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function enrolledCourses()
    {
        return $this->belongsToMany(Course::class, 'course_enrollments')
            ->withPivot(['status', 'progress_percentage', 'enrolled_at', 'completed_at'])
            ->withTimestamps();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByRole($query, $role)
    {
        return $query->where('role', $role);
    }

    public function scopeStudents($query)
    {
        return $query->whereIn('role', ['student', 'school_student']);
    }

    public function scopeTeachers($query)
    {
        return $query->whereIn('role', ['teacher', 'school_teacher']);
    }

    public function scopeAdmins($query)
    {
        return $query->whereIn('role', ['admin', 'platform_admin', 'school_admin']);
    }

    public function scopeBySchool($query, $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }

    public function scopeByStage($query, $stageId)
    {
        return $query->where('educational_stage_id', $stageId);
    }

    // Accessors
    public function getIsStudentAttribute()
    {
        return in_array($this->role, ['student', 'school_student']);
    }

    public function getIsTeacherAttribute()
    {
        return in_array($this->role, ['teacher', 'school_teacher']);
    }

    public function getIsAdminAttribute()
    {
        return in_array($this->role, ['admin', 'platform_admin']);
    }

    public function isPendingTeacher(): bool
    {
        return \App\Support\RoleHelper::isTeacher($this) && $this->approval_status === 'pending';
    }

    public function isApprovedTeacher(): bool
    {
        return \App\Support\RoleHelper::isApprovedTeacher($this);
    }

    public function getIsPlatformAdminAttribute()
    {
        return $this->role === 'platform_admin';
    }

    public function getIsSchoolAdminAttribute()
    {
        return $this->role === 'school_admin';
    }

    public function getDisplayRoleAttribute()
    {
        return ucfirst(str_replace('_', ' ', $this->role));
    }

    public function getAgeAttribute()
    {
        return $this->birth_date ? $this->birth_date->age : null;
    }
}
