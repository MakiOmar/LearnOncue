<?php

namespace App\Http\Controllers\Api;

use App\Actions\Users\DeleteUsers;
use App\Http\Controllers\Controller;
use App\Http\Middleware\SetValidationLocale;
use App\Http\Requests\ImportUsersRequest;
use App\Models\User;
use App\Services\UserCsvImporter;
use App\Support\UserListQuery;
use App\Support\UserMail;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class UserBulkController extends Controller
{
    use ApiResponse;

    /**
     * Bulk operations for users (admin only).
     */
    public function bulkOperations(Request $request, DeleteUsers $deleteUsers)
    {
        $validated = $request->validate([
            'action' => 'required|in:verify,unverify,activate,deactivate,delete,notify',
            'user_ids' => 'required|array|min:1|max:500',
            'user_ids.*' => 'exists:users,id',
            'subject' => 'required_if:action,notify|string|max:255',
            'message' => 'required_if:action,notify|string|max:1000',
            'notification_type' => 'required_if:action,notify|in:email,notification,both'
        ]);

        $users = User::whereIn('id', $validated['user_ids']);
        $count = 0;

        switch ($validated['action']) {
            case 'verify':
                $count = $users->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
                break;

            case 'unverify':
                $count = $users->whereNotNull('email_verified_at')->update(['email_verified_at' => null]);
                break;

            case 'activate':
                $count = $users->update(['is_active' => true]);
                break;

            case 'deactivate':
                $users->whereKeyNot($request->user()->id);
                $ids = (clone $users)->pluck('id');
                $count = $users->update(['is_active' => false]);
                PersonalAccessToken::where('tokenable_type', (new User)->getMorphClass())->whereIn('tokenable_id', $ids)->delete();
                break;

            case 'delete':
                // Prevent deleting admin users
                $adminUsers = (clone $users)->whereIn('role', ['admin', 'platform_admin'])->count();
                if ($adminUsers > 0) {
                    throw ValidationException::withMessages(['user_ids' => SetValidationLocale::message('cannot_delete_admins')]);
                }
                $ids = (clone $users)->pluck('id')->all();
                if ($refusal = $deleteUsers->handle($ids)) {
                    return $this->errorResponse($refusal, 422);
                }
                $count = count($ids);
                break;

            case 'notify':
                $usersList = $users->get();
                foreach ($usersList as $user) {
                    if (UserMail::queuePlainText($user, $validated['subject'], $validated['message'], $validated['notification_type'])) {
                        $count++;
                    }
                }
                if ($count === 0) {
                    return $this->errorResponse(api_message('in_app_notifications_are_not_available'), 422);
                }
                break;
        }

        return $this->successResponse([
            'action' => $validated['action'],
            'affected_count' => $count,
            'user_ids' => $validated['user_ids']
        ], api_message('bulk_action_completed_successfully', ['action' => $validated['action']]));
    }

    /**
     * Export users to CSV (admin only).
     */
    public function export(Request $request)
    {
        $validated = $request->validate([
            'filters' => 'nullable|array',
            'filters.role' => 'nullable|string|max:50',
            'filters.search' => 'nullable|string|max:100',
            'filters.status' => 'nullable|string|max:20',
            'ids' => 'nullable|array|max:500',
            'ids.*' => 'integer',
        ]);

        $query = empty($validated['ids'])
            ? UserListQuery::filtered($validated['filters'] ?? [])
            : User::query()->whereIn('id', $validated['ids']);

        $fields = ['id', 'name', 'email', 'phone', 'role', 'is_active', 'email_verified', 'created_at'];
        $filename = 'users_export_'.date('Y-m-d_H-i-s').'.csv';

        return response()->streamDownload(function () use ($query, $fields) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $fields, escape: '');

            $query->chunkById(500, function ($users) use ($file) {
                foreach ($users as $user) {
                    $row = [
                        $user->id, $user->name, $user->email, $user->phone, $user->role,
                        $user->is_active ? 1 : 0, $user->email_verified_at ? 1 : 0,
                        $user->created_at?->toDateString(),
                    ];
                    fputcsv($file, array_map(fn ($value) => $this->csvSafe($value), $row), escape: '');
                }
            });

            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Import users from CSV (admin only).
     */
    public function import(ImportUsersRequest $request, UserCsvImporter $importer)
    {
        $validated = $request->validated();

        return $this->successResponse(
            $importer->import($request->file('file'), (bool) ($validated['update_existing'] ?? false), $request->user()), api_message('import_completed_successfully')
        );
    }

    private function csvSafe($value)
    {
        // Keep spreadsheet apps from evaluating user-supplied values as formulas.
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) && ! preg_match('/^\+?[\d\s()-]+$/', $value)
            ? "'".$value
            : $value;
    }
}
