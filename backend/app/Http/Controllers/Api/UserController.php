<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\EducationalStage;
use App\Models\Subject;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of users (admin only).
     */
    public function index(Request $request)
    {
        $query = User::with(['educationalStages', 'subjects', 'school']);

        // Filter by role
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        // Filter by educational stage
        if ($request->has('educational_stage_id')) {
            $query->whereHas('educationalStages', function($q) use ($request) {
                $q->where('educational_stage_id', $request->educational_stage_id);
            });
        }

        // Filter by subject
        if ($request->has('subject_id')) {
            $query->whereHas('subjects', function($q) use ($request) {
                $q->where('subject_id', $request->subject_id);
            });
        }

        $users = $query->paginate(15);
        return $this->successResponse($users, 'Users retrieved successfully');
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
            'role' => 'required|in:admin,teacher,student,parent',
            'phone' => 'nullable|string|max:20',
            'school_id' => 'nullable|exists:schools,id',
            'educational_stage_ids' => 'nullable|array',
            'educational_stage_ids.*' => 'exists:educational_stages,id',
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'exists:subjects,id',
            'is_active' => 'boolean'
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'school_id' => $validated['school_id'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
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
            $user->load(['educationalStages', 'subjects', 'school']),
            'User created successfully',
            201
        );
    }

    /**
     * Display the specified user.
     */
    public function show(User $user)
    {
        return $this->successResponse(
            $user->load(['educationalStages', 'subjects', 'school']),
            'User retrieved successfully'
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
            'role' => 'sometimes|required|in:admin,teacher,student,parent',
            'phone' => 'nullable|string|max:20',
            'school_id' => 'nullable|exists:schools,id',
            'educational_stage_ids' => 'nullable|array',
            'educational_stage_ids.*' => 'exists:educational_stages,id',
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'exists:subjects,id',
            'is_active' => 'boolean'
        ]);

        $user->update($validated);

        // Sync educational stages
        if (isset($validated['educational_stage_ids'])) {
            $user->educationalStages()->sync($validated['educational_stage_ids']);
        }

        // Sync subjects
        if (isset($validated['subject_ids'])) {
            $user->subjects()->sync($validated['subject_ids']);
        }

        return $this->successResponse(
            $user->load(['educationalStages', 'subjects', 'school']),
            'User updated successfully'
        );
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user)
    {
        $user->delete();
        return $this->successResponse(null, 'User deleted successfully');
    }

    /**
     * Get teachers by educational stage.
     */
    public function teachersByStage($stageId)
    {
        $teachers = User::where('role', 'teacher')
            ->whereHas('educationalStages', function($q) use ($stageId) {
                $q->where('educational_stage_id', $stageId);
            })
            ->with(['educationalStages', 'subjects', 'school'])
            ->get();

        return $this->successResponse($teachers, 'Teachers retrieved successfully');
    }

    /**
     * Get teachers by subject.
     */
    public function teachersBySubject($subjectId)
    {
        $teachers = User::where('role', 'teacher')
            ->whereHas('subjects', function($q) use ($subjectId) {
                $q->where('subject_id', $subjectId);
            })
            ->with(['educationalStages', 'subjects', 'school'])
            ->get();

        return $this->successResponse($teachers, 'Teachers retrieved successfully');
    }

    /**
     * Get students by educational stage.
     */
    public function studentsByStage($stageId)
    {
        $students = User::where('role', 'student')
            ->whereHas('educationalStages', function($q) use ($stageId) {
                $q->where('educational_stage_id', $stageId);
            })
            ->with(['educationalStages', 'subjects', 'school'])
            ->get();

        return $this->successResponse($students, 'Students retrieved successfully');
    }

    /**
     * Get students by subject.
     */
    public function studentsBySubject($subjectId)
    {
        $students = User::where('role', 'student')
            ->whereHas('subjects', function($q) use ($subjectId) {
                $q->where('subject_id', $subjectId);
            })
            ->with(['educationalStages', 'subjects', 'school'])
            ->get();

        return $this->successResponse($students, 'Students retrieved successfully');
    }
} 