<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    /**
     * Success response
     */
    protected function successResponse($data = null, string $message = '', int $code = 200): JsonResponse
    {
        $message = $message !== '' ? $message : api_message('success');

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], $code);
    }

    /**
     * Error response
     */
    protected function errorResponse(string $message = '', int $code = 400, $errors = null): JsonResponse
    {
        $message = $message !== '' ? $message : api_message('error');
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    /**
     * Validation error response
     */
    protected function validationErrorResponse($errors, string $message = ''): JsonResponse
    {
        return $this->errorResponse($message !== '' ? $message : api_message('validation_failed'), 422, $errors);
    }

    /**
     * Not found response
     */
    protected function notFoundResponse(string $message = ''): JsonResponse
    {
        return $this->errorResponse($message !== '' ? $message : api_message('resource_not_found'), 404);
    }

    /**
     * Unauthorized response
     */
    protected function unauthorizedResponse(string $message = ''): JsonResponse
    {
        return $this->errorResponse($message !== '' ? $message : api_message('unauthorized'), 401);
    }

    /**
     * Forbidden response
     */
    protected function forbiddenResponse(string $message = ''): JsonResponse
    {
        return $this->errorResponse($message !== '' ? $message : api_message('forbidden'), 403);
    }

    /**
     * Created response
     */
    protected function createdResponse($data = null, string $message = ''): JsonResponse
    {
        return $this->successResponse($data, $message !== '' ? $message : api_message('resource_created_successfully'), 201);
    }

    /**
     * No content response
     */
    protected function noContentResponse(): JsonResponse
    {
        return response()->json(null, 204);
    }
} 