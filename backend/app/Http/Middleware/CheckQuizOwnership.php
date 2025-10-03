<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Quiz;

class CheckQuizOwnership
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

        // Admin can access all quizzes
        if ($user->role === 'admin') {
            return $next($request);
        }

        // Get quiz from route parameter
        $quizId = $request->route('quiz');
        
        if ($quizId) {
            $quiz = Quiz::with(['course', 'lesson.course'])->find($quizId);
            
            if (!$quiz) {
                return response()->json([
                    'success' => false,
                    'message' => 'Quiz not found'
                ], 404);
            }

            // Check ownership based on quiz type
            $hasAccess = false;
            
            if ($quiz->course && $quiz->course->instructor_id === $user->id) {
                $hasAccess = true;
            }
            
            if ($quiz->lesson && $quiz->lesson->course->instructor_id === $user->id) {
                $hasAccess = true;
            }

            if (!$hasAccess && !$user->is_admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. You can only access quizzes from your own courses.'
                ], 403);
            }
        }

        return $next($request);
    }
}
