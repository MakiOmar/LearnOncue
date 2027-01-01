<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Level;
use App\Models\User;
use App\Services\AcademicYearService;
use App\Services\StudentTokenService;
use App\Support\EgyptianPhone;
use App\Support\RoleHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AcademicYearService $years,
        private StudentTokenService $tokens,
    ) {
    }

    /**
     * Register a new user
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:student,teacher',
            'language_preference' => 'nullable|string|in:Arabic,English',
            'educational_stage_id' => 'nullable|exists:educational_stages,id',
            'level_id' => 'nullable|exists:levels,id',
            'school_id' => 'prohibited',
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $levelId = $request->level_id;
        if ($request->role === 'student' && $levelId && $request->educational_stage_id) {
            $level = Level::find($levelId);
            if (! $level || (int) $level->educational_stage_id !== (int) $request->educational_stage_id) {
                return $this->validationErrorResponse(['level_id' => [api_message('level_must_belong_to_the_selected_stage')]]);
            }
        }

        $phone = $request->phone ? (EgyptianPhone::normalize($request->phone) ?: $request->phone) : null;
        $year = $this->years->current();

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'approval_status' => $request->role === 'teacher' ? 'pending' : 'approved',
            'language_preference' => $request->language_preference ?? 'Arabic',
            'educational_stage_id' => $request->educational_stage_id,
            'level_id' => $request->role === 'student' ? $levelId : null,
            'level_confirmed_year' => ($request->role === 'student' && $request->educational_stage_id && $levelId) ? $year : null,
            'phone' => $phone,
            'birth_date' => $request->birth_date,
        ]);

        $token = $this->tokens->issue($user)->plainTextToken;

        return $this->createdResponse([
            'user' => UserResource::payload($user->load(['educationalStage', 'level'])),
            'token' => $token,
            'token_type' => 'Bearer'
        ], api_message('user_registered_successfully'));
    }

    /**
     * Login user
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->unauthorizedResponse(api_message('invalid_credentials'));
        }

        if (!$user->is_active) {
            return $this->forbiddenResponse(api_message('account_is_deactivated'));
        }

        $token = $this->tokens->issue($user)->plainTextToken;

        return $this->successResponse([
            'user' => UserResource::payload($user->load(['educationalStage', 'level'])),
            'token' => $token,
            'token_type' => 'Bearer'
        ], api_message('login_successful'));
    }

    /**
     * Logout user
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, api_message('logged_out_successfully'));
    }

    /**
     * Get authenticated user profile
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load(['educationalStage', 'level']);

        return $this->successResponse(['user' => UserResource::payload($user)]);
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'language_preference' => 'nullable|string|in:Arabic,English',
            'educational_stage_id' => 'nullable|exists:educational_stages,id',
            'level_id' => 'nullable|exists:levels,id',
            'confirm_level' => 'sometimes|boolean',
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date',
            'profile_image' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $payload = $request->only(['name', 'language_preference', 'phone', 'birth_date', 'profile_image']);
        if ($request->filled('phone')) {
            $payload['phone'] = EgyptianPhone::normalize($request->phone) ?: $request->phone;
        }

        if (RoleHelper::isStudent($user)) {
            $year = $this->years->current();
            $alreadySet = $user->educational_stage_id && $user->level_id;
            $yearConfirmed = $year && $user->level_confirmed_year === $year;
            $wantsLevelChange = $request->exists('educational_stage_id') || $request->exists('level_id') || $request->boolean('confirm_level');

            if ($wantsLevelChange) {
                if ($alreadySet && $yearConfirmed) {
                    return $this->errorResponse(api_message('stage_and_level_cannot_be_changed_after_they_are_set'), 422);
                }

                $stageId = $request->input('educational_stage_id', $user->educational_stage_id);
                $levelId = $request->input('level_id', $user->level_id);
                if (! $stageId || ! $levelId) {
                    return $this->validationErrorResponse(['level_id' => [api_message('stage_and_level_are_required')]]);
                }
                $level = Level::find($levelId);
                if (! $level || (int) $level->educational_stage_id !== (int) $stageId) {
                    return $this->validationErrorResponse(['level_id' => [api_message('level_must_belong_to_the_selected_stage')]]);
                }

                $payload['educational_stage_id'] = $stageId;
                $payload['level_id'] = $levelId;
                $payload['level_confirmed_year'] = $year;
            }
        }

        $user->update($payload);

        return $this->successResponse([
            'user' => UserResource::payload($user->load(['educationalStage', 'level']))
        ], api_message('profile_updated_successfully'));
    }

    /**
     * Change password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return $this->errorResponse(api_message('current_password_is_incorrect'), 400);
        }

        $user->update([
            'password' => Hash::make($request->new_password)
        ]);

        if (RoleHelper::isStudent($user)) {
            $currentId = $user->currentAccessToken()?->id;
            $user->tokens()->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))->delete();
        }

        return $this->successResponse(null, api_message('password_changed_successfully'));
    }

    /**
     * Refresh token
     */
    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();
        
        // Revoke current token
        $token = $this->tokens->issue($user)->plainTextToken;

        return $this->successResponse([
            'token' => $token,
            'token_type' => 'Bearer'
        ], api_message('token_refreshed_successfully'));
    }
} 