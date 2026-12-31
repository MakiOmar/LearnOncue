<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutCourseRequest;
use App\Models\Course;
use App\Services\CheckoutService;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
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
        } catch (QueryException $e) {
            if ($this->isDuplicateReference($e)) {
                return $this->errorResponse(api_message('this_payment_reference_has_already_been_used'), 409);
            }

            throw $e;
        } catch (RuntimeException $e) {
            $code = $e->getCode();
            if (! in_array($code, [400, 403, 404, 409, 422, 502], true)) {
                $code = 422;
            }

            return $this->errorResponse($e->getMessage(), $code);
        }

        return $this->successResponse($result, api_message('checkout_started'), 201);
    }

    private function isDuplicateReference(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? '');
        $message = $e->getMessage();

        return str_contains($message, 'normalized_reference')
            || str_contains($message, 'payment_requests_normalized_reference_unique')
            || ($sqlState === '23000' && str_contains($message, 'payment_requests'));
    }
}
