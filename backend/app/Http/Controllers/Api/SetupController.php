<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\SettingsService;
use App\Services\TranslationWriteService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class SetupController extends Controller
{
    use ApiResponse;

    public function __construct(
        private SettingsService $settings,
        private TranslationWriteService $translations,
    ) {
    }

    public function status()
    {
        return $this->successResponse([
            'install_completed' => $this->settings->isInstallCompleted(),
            'settings' => $this->settings->publicSettings(),
        ]);
    }

    public function store(Request $request)
    {
        $writer = $this->translations;
        $validator = Validator::make($request->all(), array_merge([
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|max:255|unique:users,email',
            'admin_password' => 'required|string|min:8|confirmed',
            'default_language' => 'nullable|in:ar,en',
            'site_name' => 'prohibited',
            'site_name_ar' => 'prohibited',
        ], $writer->nestedTranslationRules(['site_name'], 255, true, ['site_name'])));

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        try {
            $result = DB::transaction(function () use ($request) {
                if ($this->settings->isInstallCompleted()) {
                    return null;
                }

                SiteSetting::query()->firstOrCreate(
                    ['key' => 'install_completed_at'],
                    ['value' => '']
                );

                $locked = DB::table('site_settings')->where('key', 'install_completed_at')->lockForUpdate()->first();
                if ($locked && filled($locked->value)) {
                    return null;
                }

                if (User::query()->whereIn('role', ['admin', 'platform_admin'])->exists()) {
                    $this->settings->set('install_completed_at', now()->toIso8601String());

                    return null;
                }

                $admin = User::create([
                    'name' => $request->admin_name,
                    'email' => $request->admin_email,
                    'password' => Hash::make($request->admin_password),
                    'role' => 'admin',
                    'approval_status' => 'approved',
                    'language_preference' => 'Arabic',
                    'is_active' => true,
                ]);

                $this->settings->setMany([
                    'translations' => $request->input('translations'),
                    'default_language' => $request->default_language ?: 'ar',
                    'install_completed_at' => now()->toIso8601String(),
                    'current_academic_year' => '2026/2027',
                ]);

                return $admin;
            });
        } catch (\Throwable $e) {
            return $this->errorResponse(api_message('setup_failed'), 500);
        }

        if ($result === null) {
            return $this->errorResponse(api_message('setup_has_already_been_completed'), 409);
        }

        $token = $result->createToken('auth_token')->plainTextToken;

        return $this->createdResponse([
            'user' => $result,
            'token' => $token,
            'settings' => $this->settings->publicSettings(),
        ], api_message('setup_completed_successfully'));
    }
}
