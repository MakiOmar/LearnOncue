<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class DeleteUsers
{
    public function __construct(private SettingsService $settings)
    {
    }

    /**
     * Delete every user, or none when one of them holds protected records and the setting forbids removing them.
     *
     * @param  list<int>  $ids
     * @return string|null The reason the delete was refused.
     */
    public function handle(array $ids): ?string
    {
        return DB::transaction(function () use ($ids) {
            User::query()->whereIn('id', $ids)->lockForUpdate()->get(['id']);

            if (! $this->settings->deletesUserContent()) {
                $blockers = $this->blockers($ids);

                if ($blockers !== []) {
                    return api_message('cannot_delete_user_with_records', [
                        'records' => implode(', ', array_map(fn (string $key) => api_message($key), $blockers)),
                    ]);
                }
            }

            PersonalAccessToken::query()
                ->where('tokenable_type', (new User)->getMorphClass())
                ->whereIn('tokenable_id', $ids)
                ->delete();
            User::query()->whereIn('id', $ids)->delete();

            return null;
        });
    }

    /**
     * @param  list<int>  $ids
     * @return list<string>
     */
    private function blockers(array $ids): array
    {
        // Query builder on purpose: soft-deleted rows cascade too.
        $owned = fn (string $table, string $column = 'user_id'): Builder => DB::table($table)->whereIn($column, $ids);

        $checks = [
            'user_delete_blocker_courses' => [$owned('courses', 'instructor_id')],
            'user_delete_blocker_content' => [$owned('content', 'teacher_id')],
            'user_delete_blocker_live_lessons' => [$owned('live_lessons', 'instructor_id')],
            'user_delete_blocker_media' => [$owned('media', 'uploaded_by')],
            'course_delete_blocker_enrollments' => [$owned('course_enrollments')],
            'course_delete_blocker_purchases' => [$owned('course_purchases'), $owned('purchases')],
            'course_delete_blocker_payments' => [$owned('payments')],
            'course_delete_blocker_payment_requests' => [$owned('payment_requests')],
            'course_delete_blocker_quiz_attempts' => [$owned('quiz_attempts')],
            'user_delete_blocker_progress' => [$owned('lesson_progress')],
            'user_delete_blocker_content_access' => [$owned('content_access')->whereIn('access_type', ['purchased', 'assigned'])],
        ];

        return array_keys(array_filter(
            $checks,
            fn (array $queries) => collect($queries)->contains(fn (Builder $query) => $query->exists()),
        ));
    }
}
