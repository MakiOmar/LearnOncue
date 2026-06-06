<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!$request->user()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $userRole = $request->user()->role;
        
        // Map platform_admin to admin for role checking
        if ($userRole === 'platform_admin') {
            $userRole = 'admin';
        }
        
        // Map school_teacher to teacher for role checking
        if ($userRole === 'school_teacher') {
            $userRole = 'teacher';
        }

        // Map school_student to student for role checking
        if ($userRole === 'school_student') {
            $userRole = 'student';
        }

        if (!in_array($userRole, $roles)) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. Insufficient permissions.'
            ], 403);
        }

        return $next($request);
    }
} 