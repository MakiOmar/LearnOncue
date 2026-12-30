<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ConfirmPlatformAdmin extends Command
{
    protected $signature = 'learnoncue:confirm-admin {email : Surviving platform admin email}';

    protected $description = 'Keep one platform admin, demote other privileged accounts, and preserve courses and enrollments';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $admin = User::where('email', $email)->first();

        if (! $admin) {
            $this->error('Admin user not found.');

            return self::FAILURE;
        }

        $admin->update([
            'role' => 'admin',
            'approval_status' => 'approved',
            'is_active' => true,
        ]);

        User::where('id', '!=', $admin->id)
            ->whereIn('role', ['admin', 'platform_admin', 'school_admin', 'content_moderator', 'support_staff', 'parent'])
            ->update([
                'role' => 'student',
                'is_active' => false,
            ]);

        User::where('role', 'school_teacher')->update([
            'role' => 'teacher',
        ]);

        User::where('role', 'school_student')->update([
            'role' => 'student',
        ]);

        $this->info('Platform admin confirmed. Existing courses and enrollments were left unchanged.');

        return self::SUCCESS;
    }
}
