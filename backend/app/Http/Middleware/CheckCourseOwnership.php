<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Course;

class CheckCourseOwnership
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        // Admin can access all courses
        if ($user->role === 'admin') {
            return $next($request);
        }

        // Get course from route parameter
        $courseId = $request->route('course');
        
        if ($courseId) {
            $course = Course::find($courseId);
            
            if (!$course) {
                return response()->json([
                    'success' => false,
                    'message' => 'Course not found'
                ], 404);
            }

            // Check if user is the instructor or has access
            if ($course->instructor_id !== $user->id && !$user->is_admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. You can only access your own courses.'
                ], 403);
            }
        }

        return $next($request);
    }
}
