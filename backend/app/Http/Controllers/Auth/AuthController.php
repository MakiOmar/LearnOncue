<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateProfileRequest;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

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
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $levelId = $validated['level_id'] ?? null;
        if (($validated['role'] ?? null) === 'student' && $levelId && ($validated['educational_stage_id'] ?? null)) {
            $level = Level::find($levelId);
            if (! $level || (int) $level->educational_stage_id !== (int) $validated['educational_stage_id']) {
                return $this->validationErrorResponse(['level_id' => [api_message('level_must_belong_to_the_selected_stage')]]);
            }
        }

        $phone = ! empty($validated['phone']) ? (EgyptianPhone::normalize($validated['phone']) ?: $validated['phone']) : null;
        $year = $this->years->current();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'approval_status' => $validated['role'] === 'teacher' ? 'pending' : 'approved',
            'language_preference' => $validated['language_preference'] ?? 'Arabic',
            'educational_stage_id' => $validated['educational_stage_id'] ?? null,
            'level_id' => $validated['role'] === 'student' ? $levelId : null,
            'level_confirmed_year' => ($validated['role'] === 'student' && ($validated['educational_stage_id'] ?? null) && $levelId) ? $year : null,
            'phone' => $phone,
            'birth_date' => $validated['birth_date'] ?? null,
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
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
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
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validated();
        $payload = collect($validated)->only(['name', 'language_preference', 'phone', 'birth_date', 'profile_image'])->all();
        if ($request->filled('phone')) {
            $payload['phone'] = EgyptianPhone::normalize($validated['phone']) ?: $validated['phone'];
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

                $stageId = $validated['educational_stage_id'] ?? $user->educational_stage_id;
                $levelId = $validated['level_id'] ?? $user->level_id;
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
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validated();

        if (!Hash::check($validated['current_password'], $user->password)) {
            return $this->errorResponse(api_message('current_password_is_incorrect'), 400);
        }

        DB::transaction(function () use ($user, $validated) {
            $user->update([
                'password' => Hash::make($validated['new_password'])
            ]);

            $currentId = $user->currentAccessToken()?->id;
            $user->tokens()->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))->delete();
        });

        return $this->successResponse(null, api_message('password_changed_successfully'));
    }

    /**
     * Refresh token
     */
    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();
        $current = $user->currentAccessToken();

        $token = DB::transaction(function () use ($user, $current) {
            // A concurrent refresh with the same token must not mint a second replacement.
            if ($current instanceof PersonalAccessToken && ! $user->tokens()->whereKey($current->id)->delete()) {
                return null;
            }

            return $this->tokens->issue($user)->plainTextToken;
        });

        if ($token === null) {
            return $this->unauthorizedResponse(api_message('unauthenticated'));
        }

        return $this->successResponse([
            'token' => $token,
            'token_type' => 'Bearer'
        ], api_message('token_refreshed_successfully'));
    }
} 