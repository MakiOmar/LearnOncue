<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetValidationLocale;
use App\Http\Resources\UserResource;
use Illuminate\Support\Facades\Password;
use App\Models\User;
use App\Support\Pagination;
use App\Support\RoleHelper;
use App\Support\TranslationApiHelper;
use App\Support\UserListQuery;
use App\Support\UserMail;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of users (admin only).
     */
    public function index(Request $request)
    {
        $query = UserListQuery::filtered($request->only(['role', 'search', 'status']));

        if ($request->filled('educational_stage_id')) {
            $query->whereHas('educationalStages', function($q) use ($request) {
                $q->where('educational_stage_id', $request->educational_stage_id);
            });
        }

        if ($request->filled('subject_id')) {
            $query->whereHas('subjects', function($q) use ($request) {
                $q->where('subject_id', $request->subject_id);
            });
        }

        if (in_array($request->input('approval_status'), ['pending', 'approved', 'rejected'], true)) {
            $query->where('approval_status', $request->input('approval_status'));
        }

        if ($request->input('sort_by') === 'pending') {
            $query->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END");
        }

        Pagination::sort($query, $request, ['name', 'email', 'role', 'created_at']);

        $users = $query->paginate(Pagination::perPage($request));
        \App\Support\TranslationApiHelper::presentNestedLoaded($users, $request, false);
        return $this->successResponse(UserResource::payload($users), api_message('users_retrieved_successfully'));
    }

    /**
     * Store a newly created user (admin only).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(RoleHelper::ASSIGNABLE_ROLES)],
            'phone' => 'nullable|string|max:20',
            'school_id' => 'prohibited',
            'educational_stage_ids' => 'nullable|array',
            'educational_stage_ids.*' => 'exists:educational_stages,id',
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'exists:subjects,id',
            'is_active' => 'boolean',
            'approval_status' => 'nullable|in:pending,approved,rejected',
            'educational_stage_id' => 'nullable|exists:educational_stages,id',
            'level_id' => 'nullable|exists:levels,id',
        ]);

        if (! empty($validated['level_id'])) {
            $level = \App\Models\Level::find($validated['level_id']);
            if (! $level || empty($validated['educational_stage_id']) || (int) $level->educational_stage_id !== (int) $validated['educational_stage_id']) {
                return $this->errorResponse(api_message('level_must_belong_to_the_selected_educational_stage'), 422);
            }
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'role' => $validated['role'],
            'approval_status' => $validated['approval_status'] ?? ($validated['role'] === 'teacher' ? 'approved' : 'approved'),
            'phone' => $validated['phone'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'educational_stage_id' => $validated['educational_stage_id'] ?? null,
            'level_id' => $validated['level_id'] ?? null,
            'level_confirmed_year' => ! empty($validated['level_id']) ? app(\App\Services\AcademicYearService::class)->current() : null,
        ]);

        // Attach educational stages
        if (!empty($validated['educational_stage_ids'])) {
            $user->educationalStages()->attach($validated['educational_stage_ids']);
        }

        // Attach subjects
        if (!empty($validated['subject_ids'])) {
            $user->subjects()->attach($validated['subject_ids']);
        }

        return $this->successResponse(
            UserResource::payload($user->load(['educationalStages', 'subjects'])),
            api_message('user_created_successfully'),
            201
        );
    }

    /**
     * Display the specified user.
     */
    public function show(User $user)
    {
        return $this->successResponse(
            UserResource::payload($user->load(['educationalStages', 'subjects'])),
            api_message('user_retrieved_successfully')
        );
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'role' => ['sometimes', 'required', Rule::in(RoleHelper::ASSIGNABLE_ROLES)],
            'phone' => 'nullable|string|max:20',
            'school_id' => 'prohibited',
            'educational_stage_ids' => 'nullable|array',
            'educational_stage_ids.*' => 'exists:educational_stages,id',
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'exists:subjects,id',
            'is_active' => 'boolean',
            'approval_status' => 'nullable|in:pending,approved,rejected',
            'educational_stage_id' => 'nullable|exists:educational_stages,id',
            'level_id' => 'nullable|exists:levels,id',
        ]);

        if ($user->is($request->user()) && ((isset($validated['is_active']) && ! $validated['is_active']) || (isset($validated['role']) && $validated['role'] !== $user->role))) {
            throw ValidationException::withMessages(['user' => SetValidationLocale::message('cannot_change_own_account')]);
        }

        if (! empty($validated['level_id'])) {
            $level = \App\Models\Level::find($validated['level_id']);
            $stageId = $validated['educational_stage_id'] ?? $user->educational_stage_id;
            if (! $level || ! $stageId || (int) $level->educational_stage_id !== (int) $stageId) {
                return $this->errorResponse(api_message('level_must_belong_to_the_selected_educational_stage'), 422);
            }
            $validated['level_confirmed_year'] = app(\App\Services\AcademicYearService::class)->current();
        }

        $user->update($validated);
        if (array_key_exists('is_active', $validated) && ! $validated['is_active'] && \App\Support\RoleHelper::isStudent($user)) {
            $user->tokens()->delete();
        }

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        // Sync educational stages
        if (isset($validated['educational_stage_ids'])) {
            $user->educationalStages()->sync($validated['educational_stage_ids']);
        }

        // Sync subjects
        if (isset($validated['subject_ids'])) {
            $user->subjects()->sync($validated['subject_ids']);
        }

        return $this->successResponse(
            UserResource::payload($user->load(['educationalStages', 'subjects'])),
            api_message('user_updated_successfully')
        );
    }

    /**
     * Remove the specified user.
     */
    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => SetValidationLocale::message('cannot_change_own_account')]);
        }

        $user->tokens()->delete();
        $user->delete();
        return $this->successResponse(null, api_message('user_deleted_successfully'));
    }

    public function deactivate(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => SetValidationLocale::message('cannot_change_own_account')]);
        }

        $user->update(['is_active' => false]);
        $user->tokens()->delete();

        return $this->successResponse(UserResource::payload($user->fresh()), api_message('user_deactivated_successfully'));
    }

    public function activate(User $user)
    {
        $user->update(['is_active' => true]);

        return $this->successResponse(UserResource::payload($user->fresh()), api_message('user_activated_successfully'));
    }

    public function sendPasswordReset(User $user)
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            return $this->errorResponse(api_message('unable_to_send_reset_link'), $status === Password::RESET_THROTTLED ? 429 : 422);
        }

        return $this->successResponse(null, api_message('password_reset_link_sent'));
    }

    public function teacherStudents(Request $request)
    {
        $user = $request->user();
        $courseIds = \App\Models\Course::where('instructor_id', $user->id)->pluck('id');
        $year = app(\App\Services\AcademicYearService::class)->current();
        $studentIds = \App\Models\CourseEnrollment::whereIn('course_id', $courseIds)
            ->whereIn('status', ['active', 'completed'])
            ->when($year, fn ($query) => $query->where('academic_year', $year))
            ->pluck('user_id')
            ->unique();
        $students = User::whereIn('id', $studentIds)
            ->with(['educationalStage:id,name'])
            ->paginate(Pagination::perPage($request, 20));

        $pageIds = $students->getCollection()->pluck('id');
        $enrollments = \App\Models\CourseEnrollment::query()
            ->with(['course:id,title,slug,language_code,subject_id'])
            ->whereIn('user_id', $pageIds)
            ->whereIn('course_id', $courseIds)
            ->whereIn('status', ['active', 'completed'])
            ->when($year, fn ($query) => $query->where('academic_year', $year))
            ->orderBy('enrolled_at')
            ->get();
        TranslationApiHelper::presentNestedLoaded($enrollments, $request, false);

        $purchases = \App\Models\CoursePurchase::query()
            ->whereIn('user_id', $pageIds)
            ->whereIn('course_id', $courseIds)
            ->when($year, fn ($query) => $query->where('academic_year', $year))
            ->orderByDesc('id')
            ->get()
            ->unique(fn ($purchase) => $purchase->user_id.'-'.$purchase->course_id)
            ->keyBy(fn ($purchase) => $purchase->user_id.'-'.$purchase->course_id);

        $enrollmentsByStudent = $enrollments->groupBy('user_id');
        $students->setCollection($students->getCollection()->map(function (User $student) use ($enrollmentsByStudent, $purchases) {
            $rows = ($enrollmentsByStudent->get($student->id) ?? collect())->map(function ($enrollment) use ($purchases) {
                $purchase = $purchases->get($enrollment->user_id.'-'.$enrollment->course_id);

                return [
                    'id' => $enrollment->id,
                    'course_id' => $enrollment->course_id,
                    'course_title' => $enrollment->course?->title,
                    'course_slug' => $enrollment->course?->slug,
                    'subject_id' => $enrollment->course?->subject_id,
                    'status' => $enrollment->status,
                    'progress_percentage' => (float) $enrollment->progress_percentage,
                    'lessons_completed' => (int) $enrollment->lessons_completed,
                    'total_lessons' => (int) $enrollment->total_lessons,
                    'enrolled_at' => $enrollment->enrolled_at,
                    'payment_status' => $purchase?->payment_status,
                ];
            })->values();

            $student->setAttribute('enrollments', $rows);
            $student->setAttribute('enrollment_status', $rows->contains(fn ($row) => $row['status'] === 'active')
                ? 'active'
                : ($rows->first()['status'] ?? null));
            $student->setAttribute('lessons_completed', (int) $rows->sum('lessons_completed'));
            $student->setAttribute('total_lessons', (int) $rows->sum('total_lessons'));
            $student->setAttribute(
                'progress_percentage',
                $rows->sum('total_lessons') > 0
                    ? round(($rows->sum('lessons_completed') / $rows->sum('total_lessons')) * 100, 2)
                    : 0
            );

            return $student;
        }));

        $stages = $students->getCollection()
            ->pluck('educationalStage')
            ->filter()
            ->unique('id')
            ->values();
        if ($stages->isNotEmpty()) {
            TranslationApiHelper::presentEducationalStages($stages, $request, false);
        }

        return $this->successResponse(UserResource::payload($students), api_message('teacher_students_retrieved_successfully'));
    }

    /**
     * Get teachers by educational stage.
     */
    public function teachersByStage(Request $request, $stageId)
    {
        return $this->paginatedRoleUsers(
            $request,
            User::where('role', 'teacher')->whereHas('educationalStages', function ($q) use ($stageId) {
                $q->where('educational_stage_id', $stageId);
            }),
            'teachers_retrieved_successfully'
        );
    }

    /**
     * Get teachers by subject.
     */
    public function teachersBySubject(Request $request, $subjectId)
    {
        return $this->paginatedRoleUsers(
            $request,
            User::where('role', 'teacher')->whereHas('subjects', function ($q) use ($subjectId) {
                $q->where('subject_id', $subjectId);
            }),
            'teachers_retrieved_successfully'
        );
    }

    /**
     * Get students by educational stage.
     */
    public function studentsByStage(Request $request, $stageId)
    {
        return $this->paginatedRoleUsers(
            $request,
            User::where('role', 'student')->whereHas('educationalStages', function ($q) use ($stageId) {
                $q->where('educational_stage_id', $stageId);
            }),
            'students_retrieved_successfully'
        );
    }

    /**
     * Get students by subject.
     */
    public function studentsBySubject(Request $request, $subjectId)
    {
        return $this->paginatedRoleUsers(
            $request,
            User::where('role', 'student')->whereHas('subjects', function ($q) use ($subjectId) {
                $q->where('subject_id', $subjectId);
            }),
            'students_retrieved_successfully'
        );
    }

    private function paginatedRoleUsers(Request $request, $query, string $message)
    {
        $query->with(['educationalStages', 'subjects']);
        Pagination::sort($query, $request, ['name', 'email', 'created_at']);
        $users = $query->paginate(Pagination::perPage($request));
        TranslationApiHelper::presentNestedLoaded($users, $request, false);

        return $this->successResponse(UserResource::payload($users), api_message($message));
    }

    /**
     * Manually verify a user (admin only).
     */
    public function verify(User $user)
    {
        if ($user->email_verified_at) {
            return $this->errorResponse(api_message('user_is_already_verified'), 422);
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        return $this->successResponse(
            UserResource::payload($user->load(['educationalStages', 'subjects'])),
            api_message('user_verified_successfully')
        );
    }

    /**
     * Manually unverify a user (admin only).
     */
    public function unverify(User $user)
    {
        if (!$user->email_verified_at) {
            return $this->errorResponse(api_message('user_is_not_verified'), 422);
        }

        $user->forceFill(['email_verified_at' => null])->save();

        return $this->successResponse(
            UserResource::payload($user->load(['educationalStages', 'subjects'])),
            api_message('user_unverified_successfully')
        );
    }

    /**
     * Send notification to user (admin only).
     */
    public function notify(Request $request, User $user)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:1000',
            'type' => 'required|in:email,notification,both'
        ]);

        if (! UserMail::queuePlainText($user, $validated['subject'], $validated['message'], $validated['type'])) {
            return $this->errorResponse(api_message('in_app_notifications_are_not_available'), 422);
        }

        return $this->successResponse([
            'user_id' => $user->id,
            'notification_sent' => true,
            'type' => $validated['type']
        ], api_message('notification_sent_successfully'));
    }
}
