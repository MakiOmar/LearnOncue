<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // config() is not bound yet in this callback; read the same env key as config/trusted-proxies.php
        $trusted = (string) env('TRUSTED_PROXIES', '');
        if ($trusted === '*') {
            $middleware->trustProxies(at: '*');
        } else {
            $proxies = array_values(array_filter(array_map('trim', explode(',', $trusted))));
            if ($proxies !== []) {
                $middleware->trustProxies(at: $proxies);
            }
        }

        $middleware->append([\App\Http\Middleware\SetSecurityHeaders::class]);
        $middleware->prependToGroup('api', [\App\Http\Middleware\SetContentLocaleFromRequest::class]);
        $middleware->appendToGroup('api', [\App\Http\Middleware\SetValidationLocale::class]);
        $middleware->throttleApi();
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'course.ownership' => \App\Http\Middleware\CheckCourseOwnership::class,
            'lesson.ownership' => \App\Http\Middleware\CheckLessonOwnership::class,
            'quiz.ownership' => \App\Http\Middleware\CheckQuizOwnership::class,
            'sanitize.input' => \App\Http\Middleware\SanitizeInput::class,
            'rate.limit.quiz' => \App\Http\Middleware\RateLimitQuizAttempts::class,
            'validate.uploads' => \App\Http\Middleware\ValidateFileUploads::class,
            'large.uploads' => \App\Http\Middleware\HandleLargeFileUploads::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $retryAfter = $e->getHeaders()['Retry-After'] ?? 60;

                return response()->json([
                    'success' => false,
                    'message' => 'Too many requests',
                ], 429)->withHeaders([
                    'Retry-After' => $retryAfter,
                ]);
            }
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Resource not found',
                ], 404);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $message = $e->getPrevious() instanceof ModelNotFoundException
                    ? 'Resource not found'
                    : 'Route not found';

                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 404);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401);
            }
        });

        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            if ($e instanceof ValidationException) {
                return null;
            }

            if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < Response::HTTP_INTERNAL_SERVER_ERROR) {
                return null;
            }

            $status = $e instanceof HttpExceptionInterface
                ? $e->getStatusCode()
                : Response::HTTP_INTERNAL_SERVER_ERROR;

            if ($status < Response::HTTP_INTERNAL_SERVER_ERROR) {
                return null;
            }

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Server error',
            ], $status);
        });
    })->create();
