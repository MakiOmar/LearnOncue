<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class RoleNormalizer
{
    private const KNOWN = [
        'admin',
        'platform_admin',
        'teacher',
        'school_teacher',
        'student',
        'school_student',
        'school_admin',
        'content_moderator',
        'support_staff',
        'parent',
    ];

    public static function run(): void
    {
        $unknown = DB::table('users')
            ->whereNotIn('role', self::KNOWN)
            ->whereNotNull('role')
            ->distinct()
            ->pluck('role');

        if ($unknown->isNotEmpty()) {
            throw new RuntimeException('Unknown roles block the school migration: '.$unknown->implode(', '));
        }

        DB::table('users')->where('role', 'platform_admin')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'school_teacher')->update(['role' => 'teacher']);
        DB::table('users')->where('role', 'school_student')->update(['role' => 'student']);
        DB::table('users')->whereIn('role', ['school_admin', 'content_moderator', 'support_staff', 'parent'])->update([
            'role' => 'student',
            'is_active' => false,
        ]);
        DB::table('users')->where('role', 'teacher')->whereNull('approval_status')->update([
            'approval_status' => 'approved',
        ]);
    }
}
