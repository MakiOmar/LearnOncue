<?php

namespace App\Services;

use App\Http\Middleware\SetValidationLocale;
use App\Models\User;
use App\Support\RoleHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserCsvImporter
{
    public const MAX_ROWS = 500;

    private const COLUMNS = ['name', 'email', 'phone', 'role', 'password', 'is_active', 'email_verified'];

    public function import(UploadedFile $file, bool $updateExisting, User $actor): array
    {
        [$headers, $rows] = $this->read($file);

        $emails = collect($rows)->pluck('data.email')->filter()->unique()->values();
        $existing = User::whereIn('email', $emails)->get()->keyBy(fn (User $user) => mb_strtolower($user->email));

        $imported = 0;
        $updated = 0;
        $errors = [];
        $seen = [];

        DB::transaction(function () use ($rows, $existing, $updateExisting, $actor, &$imported, &$updated, &$errors, &$seen) {
            foreach ($rows as ['line' => $line, 'data' => $data]) {
                $fail = function (string $field, string $message) use (&$errors, $line, $data) {
                    $errors[] = ['row' => $line, 'field' => $field, 'message' => $message, 'data' => array_diff_key($data, ['password' => true])];
                };

                $validator = Validator::make($data, [
                    'name' => 'required|string|max:255',
                    'email' => 'required|email|max:255',
                    'phone' => 'nullable|string|max:20',
                    'role' => ['nullable', Rule::in(RoleHelper::ASSIGNABLE_ROLES)],
                    'password' => 'nullable|string|min:8',
                    'is_active' => 'nullable|in:0,1,true,false',
                    'email_verified' => 'nullable|in:0,1,true,false',
                ]);

                if ($validator->fails()) {
                    foreach ($validator->errors()->toArray() as $field => $messages) {
                        $fail($field, $messages[0]);
                    }

                    continue;
                }

                $key = mb_strtolower($data['email']);
                if (isset($seen[$key])) {
                    $fail('email', SetValidationLocale::message('import_duplicate_email'));

                    continue;
                }
                $seen[$key] = true;

                $user = $existing->get($key);
                if ($user && ! $updateExisting) {
                    $fail('email', SetValidationLocale::message('import_email_taken'));

                    continue;
                }

                $attributes = array_filter([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'role' => $data['role'] ?? null,
                    'password' => $data['password'] ?? null,
                ], fn ($value) => $value !== null && $value !== '');

                if (filled($data['is_active'] ?? null)) {
                    $attributes['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
                }

                if ($user && $user->is($actor) && (($attributes['is_active'] ?? true) === false || ($attributes['role'] ?? $user->role) !== $user->role)) {
                    $fail('email', SetValidationLocale::message('cannot_change_own_account'));

                    continue;
                }

                if ($user) {
                    $user->fill($attributes);
                    $updated++;
                } else {
                    $user = new User($attributes + [
                        'role' => 'student',
                        'password' => Str::random(32),
                        'is_active' => true,
                        'approval_status' => 'approved',
                    ]);
                    $imported++;
                }

                if (filled($data['email_verified'] ?? null)) {
                    $user->email_verified_at = filter_var($data['email_verified'], FILTER_VALIDATE_BOOLEAN) ? ($user->email_verified_at ?? now()) : null;
                }

                $user->save();

                if (! $user->is_active) {
                    $user->tokens()->delete();
                }
            }
        });

        $failedRows = collect($errors)->pluck('row')->unique()->count();

        return [
            'imported_count' => $imported,
            'updated_count' => $updated,
            'failed_count' => $failedRows,
            'errors' => $errors,
            'total_processed' => count($rows),
            'columns' => array_values(array_diff($headers, ['password'])),
        ];
    }

    private function read(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        $headers = fgetcsv($handle, escape: '') ?: [];
        $headers = array_map(fn ($header) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $header))), $headers);

        if (! in_array('name', $headers, true) || ! in_array('email', $headers, true)) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => SetValidationLocale::message('import_missing_columns')]);
        }

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($handle, escape: '')) !== false) {
            $line++;
            if ($values === [null] || implode('', array_map('trim', array_map('strval', $values))) === '') {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);
                throw ValidationException::withMessages(['file' => SetValidationLocale::message('import_too_many_rows', ['max' => self::MAX_ROWS])]);
            }

            $data = [];
            foreach ($headers as $index => $header) {
                if (in_array($header, self::COLUMNS, true)) {
                    $value = trim((string) ($values[$index] ?? ''));
                    $data[$header] = $value === '' ? null : (in_array($header, ['role', 'is_active', 'email_verified'], true) ? strtolower($value) : $value);
                }
            }
            $rows[] = ['line' => $line, 'data' => $data];
        }
        fclose($handle);

        return [array_values(array_intersect($headers, self::COLUMNS)), $rows];
    }
}
