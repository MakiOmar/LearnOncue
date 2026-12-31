<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class UserTeacherReviewController extends Controller
{
    use ApiResponse;

    public function approveTeacher(User $user)
    {
        if (! in_array($user->role, ['teacher', 'school_teacher'], true)) {
            return $this->errorResponse(api_message('user_is_not_a_teacher'), 422);
        }

        $user->update(['role' => 'teacher', 'approval_status' => 'approved', 'is_active' => true, 'rejection_reason' => null]);

        return $this->successResponse(UserResource::payload($user->fresh()), api_message('teacher_approved_successfully'));
    }

    public function rejectTeacher(Request $request, User $user)
    {
        $validated = $request->validate(['rejection_reason' => 'required|string|max:500']);

        if (! in_array($user->role, ['teacher', 'school_teacher'], true)) {
            return $this->errorResponse(api_message('user_is_not_a_teacher'), 422);
        }

        $user->update(['approval_status' => 'rejected', 'rejection_reason' => trim($validated['rejection_reason'])]);

        return $this->successResponse(UserResource::payload($user->fresh()), api_message('teacher_rejected_successfully'));
    }

    public function bulkReviewTeachers(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'user_ids' => 'required|array|min:1|max:100',
            'user_ids.*' => 'integer|distinct|exists:users,id',
            'rejection_reason' => 'required_if:action,reject|nullable|string|max:500',
        ]);

        $teachers = User::whereIn('id', $validated['user_ids'])->whereIn('role', ['teacher', 'school_teacher']);
        $affected = $validated['action'] === 'approve'
            ? $teachers->update(['role' => 'teacher', 'approval_status' => 'approved', 'is_active' => true, 'rejection_reason' => null])
            : $teachers->update(['approval_status' => 'rejected', 'rejection_reason' => trim($validated['rejection_reason'])]);

        return $this->successResponse(['action' => $validated['action'], 'affected_count' => $affected], api_message('teachers_reviewed_successfully'));
    }
}
