<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSetupRequest;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\SettingsService;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SetupController extends Controller
{
    use ApiResponse;

    public function __construct(private SettingsService $settings)
    {
    }

    public function status()
    {
        return $this->successResponse([
            'install_completed' => $this->settings->isInstallCompleted(),
            'settings' => $this->settings->publicSettings(),
        ]);
    }

    public function store(StoreSetupRequest $request)
    {
        $validated = $request->validated();

        try {
            $result = DB::transaction(function () use ($validated) {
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
                    'name' => $validated['admin_name'],
                    'email' => $validated['admin_email'],
                    'password' => Hash::make($validated['admin_password']),
                    'role' => 'admin',
                    'approval_status' => 'approved',
                    'language_preference' => 'Arabic',
                    'is_active' => true,
                ]);

                $this->settings->setMany([
                    'translations' => $validated['translations'],
                    'default_language' => ($validated['default_language'] ?? null) ?: 'ar',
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
