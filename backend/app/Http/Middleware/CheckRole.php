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
                'message' => api_message('unauthorized')
            ], 401);
        }

        $userRole = \App\Support\RoleHelper::normalize($request->user()->role);
        $roles = array_map(fn ($role) => $role === 'instructor' ? 'teacher' : $role, $roles);

        if (!in_array($userRole, $roles, true)) {
            return response()->json([
                'success' => false,
                'message' => api_message('access_denied_insufficient_permissions')
            ], 403);
        }

        return $next($request);
    }
} 