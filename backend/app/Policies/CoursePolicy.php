<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;
use App\Services\LessonAccessService;
use App\Support\RoleHelper;

class CoursePolicy
{
    public function __construct(private LessonAccessService $access)
    {
    }

    public function view(?User $user, Course $course): bool
    {
        return $this->access->canManageCourse($user, $course)
            || $course->isPubliclyListed();
    }

    public function create(User $user): bool
    {
        return RoleHelper::isAdmin($user) || RoleHelper::isTeacher($user);
    }

    public function update(User $user, Course $course): bool
    {
        return $this->access->canManageCourse($user, $course);
    }

    public function delete(User $user, Course $course): bool
    {
        return $this->update($user, $course);
    }

    public function feature(User $user, Course $course): bool
    {
        return RoleHelper::isAdmin($user);
    }
}
