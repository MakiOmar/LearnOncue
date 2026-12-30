<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutCourseRequest;
use App\Models\Course;
use App\Services\CheckoutService;
use App\Traits\ApiResponse;
use RuntimeException;

class CheckoutController extends Controller
{
    use ApiResponse;

    public function __construct(private CheckoutService $checkout)
    {
    }

    public function store(CheckoutCourseRequest $request, Course $course)
    {
        try {
            $result = $this->checkout->checkout($request->user(), $course, $request->validated());
        } catch (RuntimeException $e) {
            $code = $e->getCode();
            if (! in_array($code, [400, 403, 404, 409, 422, 502], true)) {
                $code = 422;
            }

            return $this->errorResponse($e->getMessage(), $code);
        }

        return $this->successResponse($result, 'Checkout started', 201);
    }
}
