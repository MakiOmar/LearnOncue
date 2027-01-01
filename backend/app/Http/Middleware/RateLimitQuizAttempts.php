<?php

namespace App\Http\Middleware;

use App\Models\Quiz;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Cache;

class RateLimitQuizAttempts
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
                'message' => api_message('unauthorized')
            ], 401);
        }

        $quiz = $request->route('quiz');
        if ($quiz instanceof Quiz && $quiz->attempts()->where('user_id', $user->id)->inProgress()->exists()) {
            return $next($request);
        }

        // Rate limit quiz attempts (max 10 attempts per hour)
        $key = "quiz_attempts_user_{$user->id}";
        $attempts = Cache::get($key, 0);
        
        if ($attempts >= 10) {
            return response()->json([
                'success' => false,
                'message' => api_message('too_many_quiz_attempts_please_try_again_later')
            ], 429);
        }

        // Increment attempt counter
        Cache::put($key, $attempts + 1, 3600); // 1 hour

        $response = $next($request);

        // If quiz was successfully started, increment counter
        if ($response->getStatusCode() === 201 && 
            $request->isMethod('POST') && 
            str_contains($request->path(), 'quizzes') && 
            str_contains($request->path(), 'start')) {
            Cache::increment($key);
        }

        return $response;
    }
}
