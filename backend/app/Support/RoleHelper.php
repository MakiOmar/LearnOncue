<?php

namespace App\Support;

use App\Models\User;

class RoleHelper
{
    public const ASSIGNABLE_ROLES = [
        'admin',
        'teacher',
        'student',
        'parent',
        'school_admin',
        'school_teacher',
        'school_student',
        'platform_admin',
        'content_moderator',
        'support_staff',
    ];

    public static function normalize(?string $role): ?string
    {
        return match ($role) {
            'admin', 'platform_admin' => 'admin',
            'teacher', 'school_teacher' => 'teacher',
            'student', 'school_student' => 'student',
            default => $role,
        };
    }

    public static function isAdmin(?User $user): bool
    {
        return $user !== null && self::normalize($user->role) === 'admin';
    }

    public static function isTeacher(?User $user): bool
    {
        return $user !== null && self::normalize($user->role) === 'teacher';
    }

    public static function isStudent(?User $user): bool
    {
        return $user !== null && self::normalize($user->role) === 'student';
    }

    public static function isApprovedTeacher(?User $user): bool
    {
        return self::isTeacher($user) && ($user->approval_status ?? 'approved') === 'approved';
    }

    public static function ownsCourse(?User $user, ?int $instructorId): bool
    {
        return $user !== null && $instructorId !== null && (int) $user->id === (int) $instructorId;
    }
}
