<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    use ApiResponse;
    /**
     * Send password reset link
     */
    public function sendResetLink(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $status = Password::sendResetLink(
            $request->only('email')
        );

        // Unknown and recently requested addresses get the same answer so accounts cannot be enumerated.
        if (in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
            return $this->successResponse(null, api_message('password_reset_link_sent_to_your_email'));
        }

        return $this->errorResponse(api_message('unable_to_send_reset_link'), 400);
    }

    /**
     * Reset password
     */
    public function reset(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                DB::transaction(function () use ($user, $password) {
                    $user->forceFill([
                        'password' => Hash::make($password),
                        'remember_token' => Str::random(60),
                    ])->save();
                    $user->tokens()->delete();
                });
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return $this->successResponse(null, api_message('password_reset_successfully'));
        }

        return $this->errorResponse(api_message('unable_to_reset_password'), 400);
    }

    /**
     * Verify reset token
     */
    public function verifyToken(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string',
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $broker = Password::broker();
        $user = $broker->getUser($request->only('email'));

        if ($user && $broker->tokenExists($user, $request->token)) {
            return $this->successResponse(null, api_message('token_is_valid'));
        }

        return $this->errorResponse(api_message('invalid_or_expired_token'), 400);
    }
} 
