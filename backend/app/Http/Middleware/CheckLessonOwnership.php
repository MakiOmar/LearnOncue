<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Lesson;

class CheckLessonOwnership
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

        // Admin can access all lessons
        if ($user->role === 'admin') {
            return $next($request);
        }

        // Get lesson from route parameter
        $lessonId = $request->route('lesson');
        
        if ($lessonId) {
            $lesson = Lesson::with('course')->find($lessonId);
            
            if (!$lesson) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lesson not found'
                ], 404);
            }

            // Check if user is the course instructor or has access
            if ($lesson->course->instructor_id !== $user->id && !$user->is_admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. You can only access lessons from your own courses.'
                ], 403);
            }
        }

        return $next($request);
    }
}
