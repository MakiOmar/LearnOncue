<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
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
        //
    })->create();
