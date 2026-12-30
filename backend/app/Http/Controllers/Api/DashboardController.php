<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Content;
use App\Models\Subject;
use App\Models\EducationalStage;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\Media;
use App\Models\LiveLesson;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ApiResponse;

    /**
     * Get dashboard statistics for admin.
     */
    public function adminStats()
    {
        $stats = [
            'total_users' => User::count(),
            'total_students' => User::where('role', 'student')->count(),
            'total_teachers' => User::whereIn('role', ['teacher', 'school_teacher'])->count(),
            'pending_teachers' => User::where('role', 'teacher')->where('approval_status', 'pending')->count(),
            'total_admins' => User::where('role', 'admin')->count(),
            'total_content' => Content::count(),
            'total_courses' => Course::count(),
            'total_lessons' => Lesson::count(),
            'total_quizzes' => Quiz::count(),
            'total_media' => Media::count(),
            'total_live_lessons' => LiveLesson::count(),
            'published_content' => Content::where('status', 'published')->count(),
            'draft_content' => Content::where('status', 'draft')->count(),
            'total_subjects' => Subject::count(),
            'total_stages' => EducationalStage::count(),
            'recent_users' => User::latest()->take(5)->get(['id', 'name', 'email', 'role', 'created_at']),
            'recent_content' => Content::with(['subject', 'teacher'])->latest()->take(5)->get(),
            'recent_courses' => Course::with(['subject', 'instructor'])->latest()->take(5)->get(),
        ];

        return $this->successResponse($stats, 'Dashboard statistics retrieved successfully');
    }

    /**
     * Get dashboard statistics for teacher.
     */
    public function teacherStats()
    {
        $user = auth()->user();
        $courseIds = Course::where('instructor_id', $user->id)->pluck('id');

        $stats = [
            'subjects' => $user->subjects()->count(),
            'content' => Content::where('teacher_id', $user->id)->count(),
            'courses' => $courseIds->count(),
            'students' => \App\Models\CourseEnrollment::whereIn('course_id', $courseIds)->distinct('user_id')->count('user_id'),
            'pending_payments' => \App\Models\PaymentRequest::whereIn('course_id', $courseIds)->where('status', 'pending')->count(),
            'views' => 0,
            'recent_content' => Content::where('teacher_id', $user->id)
                ->with(['subject', 'educationalStage'])
                ->latest()
                ->take(5)
                ->get(),
            'recent_courses' => Course::where('instructor_id', $user->id)->latest()->take(5)->get(),
        ];

        return $this->successResponse($stats, 'Teacher dashboard statistics retrieved successfully');
    }

    /**
     * Get dashboard statistics for student.
     */
    public function studentStats()
    {
        $user = auth()->user();

        $year = app(\App\Services\AcademicYearService::class)->current();
        $enrollments = $user->enrollments()->when($year, fn ($q) => $q->where('academic_year', $year));
        $stats = [
            'subjects' => $user->subjects()->count(),
            'enrollments' => (clone $enrollments)->count(),
            'completed' => (clone $enrollments)->where('status', 'completed')->count(),
            'hours' => 0,
            'score' => 0,
            'recent_courses' => $user->enrolledCourses()
                ->when($year, fn ($q) => $q->where('course_enrollments.academic_year', $year))
                ->latest('course_enrollments.created_at')
                ->take(5)
                ->get(),
        ];

        return $this->successResponse($stats, 'Student dashboard statistics retrieved successfully');
    }

    /**
     * Get content statistics by type.
     */
    public function contentStats()
    {
        $stats = [
            'by_status' => [
                'published' => Content::where('status', 'published')->count(),
                'draft' => Content::where('status', 'draft')->count(),
                'archived' => Content::where('status', 'archived')->count(),
            ],
            'by_language' => [
                'arabic' => Content::where('teaching_language', 'arabic')->count(),
                'english' => Content::where('teaching_language', 'english')->count(),
            ],
            'by_education_type' => [
                'k12' => Content::where('education_type', 'k12')->count(),
                'university' => Content::where('education_type', 'university')->count(),
            ],
        ];

        return $this->successResponse($stats, 'Content statistics retrieved successfully');
    }

    /**
     * Get user statistics by role.
     */
    public function userStats()
    {
        $stats = [
            'by_role' => [
                'students' => User::where('role', 'student')->count(),
                'teachers' => User::where('role', 'teacher')->count(),
                'admins' => User::where('role', 'admin')->count(),
            ],
            'active_users' => User::where('is_active', true)->count(),
            'inactive_users' => User::where('is_active', false)->count(),
            'recent_registrations' => User::latest()->take(10)->get(['id', 'name', 'email', 'role', 'created_at']),
        ];

        return $this->successResponse($stats, 'User statistics retrieved successfully');
    }
} 