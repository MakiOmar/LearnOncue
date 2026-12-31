<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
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
        $middleware->append([\App\Http\Middleware\SetSecurityHeaders::class]);
        $middleware->prependToGroup('api', [
            \App\Http\Middleware\SetValidationLocale::class,
            \App\Http\Middleware\SetContentLocaleFromRequest::class,
        ]);
        $middleware->appendToGroup('api', [
            \App\Http\Middleware\ThrottleWrites::class,
            \App\Http\Middleware\ApplyPublicCache::class,
        ]);
        $middleware->throttleApi();
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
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
                    'message' => api_message('too_many_requests'),
                ], 429)->withHeaders([
                    'Retry-After' => $retryAfter,
                    'Cache-Control' => 'private, no-store',
                ]);
            }
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => api_message('resource_not_found'),
                ], 404)->header('Cache-Control', 'private, no-store');
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $message = $e->getPrevious() instanceof ModelNotFoundException
                    ? api_message('resource_not_found')
                    : api_message('route_not_found');

                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 404)->header('Cache-Control', 'private, no-store');
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => api_message('unauthenticated'),
                ], 401);
            }
        });

        $exceptions->render(function (QueryException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $message = $e->getMessage();
            if (str_contains($message, 'normalized_reference') || str_contains($message, 'payment_requests_normalized_reference_unique')) {
                return response()->json([
                    'success' => false,
                    'message' => api_message('this_payment_reference_has_already_been_used'),
                ], 409)->header('Cache-Control', 'private, no-store');
            }

            return null;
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
                'message' => api_message('server_error'),
            ], $status);
        });
    })->create();
