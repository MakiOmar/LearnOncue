<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\User;
use App\Services\Homepage\HomepageSectionResolver;
use App\Support\LocaleListing;
use App\Support\PublicCache;
use Illuminate\Support\Facades\Cache;

class PublicHomepageService
{
    public function __construct(
        private HomepageSectionResolver $sections,
        private SiteChromeService $chrome,
    ) {
    }

    /**
     * Legacy stats keys preserved for the public homepage until step 5.
     *
     * @return array{teachers: int, courses: int, lessons: int, students: int}
     */
    public function legacyStats(): array
    {
        $publishedCourseIds = Course::query()->publiclyListed()->pluck('id');

        return [
            'teachers' => User::query()
                ->where('role', 'teacher')
                ->where('approval_status', 'approved')
                ->where('is_active', true)
                ->count(),
            'courses' => $publishedCourseIds->count(),
            'lessons' => Lesson::query()
                ->whereIn('course_id', $publishedCourseIds)
                ->published()
                ->count(),
            'students' => CourseEnrollment::query()
                ->whereIn('course_id', $publishedCourseIds)
                ->where('status', 'active')
                ->distinct()
                ->count('user_id'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(?string $locale = null): array
    {
        $locale = strtolower($locale ?: LocaleListing::locale());
        $cacheKey = 'public_home:'.PublicCache::version().':'.$locale;

        return Cache::remember($cacheKey, 60, function () use ($locale) {
            return array_merge($this->legacyStats(), [
                'sections' => $this->sections->resolveVisibleSections($locale),
                'chrome' => $this->chrome->publicPayload($locale),
            ]);
        });
    }
}