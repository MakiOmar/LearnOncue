<?php

namespace App\Services\Homepage;

use App\Models\Course;
use App\Models\EducationalStage;
use App\Models\HomepageItem;
use App\Models\HomepageSection;
use App\Models\Subject;
use App\Models\User;
use App\Support\Homepage\SectionTypeRegistry;
use App\Support\LocaleListing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class HomepageSectionResolver
{
    /** @var array{stages: array<int, EducationalStage>, teachers: array<int, User>, courses: array<int, Course>, subjects: array<int, Subject>}|null */
    private ?array $recordMaps = null;

    /** @var array<string, list<array<string, mixed>>> */
    private array $autoRecords = [];

    /**
     * @return list<array<string, mixed>>
     */
    public function resolveVisibleSections(string $locale): array
    {
        $locale = strtolower($locale);
        $sections = HomepageSection::query()
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->with(['translations', 'items.translations'])
            ->get();
        $this->preloadSelectionRecords($sections);

        $payload = [];
        foreach ($sections as $section) {
            if (! SectionTypeRegistry::has($section->type)) {
                Log::warning('homepage.section.unknown_type', ['section_id' => $section->id, 'type' => $section->type]);

                continue;
            }

            $fields = $this->sectionFields($section, $locale);
            if ($fields === null) {
                continue;
            }

            $items = $this->resolveItems($section, $locale);
            $records = $this->resolveSelectionRecords($section, $locale);

            if (! HomepageSectionLocaleEvaluator::hasRenderableContent($section, $locale, $fields, $records, $items)) {
                continue;
            }

            $selection = $section->config['selection'] ?? null;
            $payload[] = [
                'key' => $section->key,
                'type' => $section->type,
                'sort_order' => $section->sort_order,
                'config' => $section->config ?? (object) [],
                'fields' => $fields,
                'items' => $items,
                'selection' => $selection ? [
                    'mode' => $selection['mode'] ?? 'manual',
                    'filter' => $selection['filter'] ?? (object) [],
                    'limit' => $selection['limit'] ?? null,
                    'record_ids' => $selection['record_ids'] ?? [],
                    'records' => $records,
                ] : null,
            ];
        }

        return $payload;
    }

    /**
     * @return array<string, string>|null
     */
    public function sectionFields(HomepageSection $section, string $locale): ?array
    {
        $row = $section->translations->firstWhere('locale', $locale);
        if (! $row) {
            return null;
        }

        $def = SectionTypeRegistry::get($section->type);
        $fields = [];
        foreach ($def['section_fields'] as $key) {
            $fields[$key] = (string) ($row->getAttribute($key) ?? '');
        }

        return $fields;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function resolveItems(HomepageSection $section, string $locale): array
    {
        $def = SectionTypeRegistry::get($section->type);
        if (! ($def['has_items'] ?? false)) {
            return [];
        }

        $items = [];
        foreach ($section->items->where('is_visible', true)->sortBy('sort_order') as $item) {
            $resolved = $this->resolveItem($item, $locale, $def['item_fields']);
            if ($resolved !== null) {
                $items[] = $resolved;
            }
        }

        return $items;
    }

    /**
     * @param  list<string>  $fieldKeys
     * @return array<string, mixed>|null
     */
    private function resolveItem(HomepageItem $item, string $locale, array $fieldKeys): ?array
    {
        $row = $item->translations->firstWhere('locale', $locale);
        if (! $row) {
            return null;
        }

        $fields = [];
        $hasLabel = false;
        foreach ($fieldKeys as $key) {
            $value = (string) ($row->getAttribute($key) ?? '');
            $fields[$key] = $value;
            if (trim($value) !== '') {
                $hasLabel = true;
            }
        }

        if (! $hasLabel) {
            return null;
        }

        return [
            'id' => $item->id,
            'sort_order' => $item->sort_order,
            'image_url' => $item->image_url,
            'link_url' => $item->link_url,
            'icon' => $item->icon,
            'config' => $item->config ?? (object) [],
            'fields' => $fields,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function resolveSelectionRecords(HomepageSection $section, string $locale): array
    {
        $selection = $section->config['selection'] ?? null;
        if (! is_array($selection)) {
            return [];
        }

        $mode = $selection['mode'] ?? 'manual';
        if ($mode === 'manual') {
            return $this->resolveManualRecords($section->type, $selection['record_ids'] ?? [], $locale);
        }

        return $this->resolveAutoRecords($section->type, $selection, $locale);
    }

    /**
     * @param  list<int|string>  $ids
     * @return list<array<string, mixed>>
     */
    private function resolveManualRecords(string $sectionType, array $ids, string $locale): array
    {
        $records = [];
        foreach ($ids as $id) {
            $record = $this->resolveRecord($sectionType, (int) $id, $locale);
            if ($record !== null) {
                $records[] = $record;
            }
        }

        return $records;
    }

    /**
     * @param  array<string, mixed>  $selection
     * @return list<array<string, mixed>>
     */
    private function resolveAutoRecords(string $sectionType, array $selection, string $locale): array
    {
        $limit = (int) ($selection['limit'] ?? 0);
        $filter = is_array($selection['filter'] ?? null) ? $selection['filter'] : [];
        $resolvedLimit = match ($sectionType) {
            'teachers' => $limit > 0 ? $limit : 8,
            'subjects' => $limit > 0 ? $limit : 6,
            'stages' => $limit > 0 ? $limit : 12,
            default => 0,
        };
        $key = $sectionType.'|'.$locale.'|'.$resolvedLimit.'|'.json_encode($filter);

        if (! array_key_exists($key, $this->autoRecords)) {
            $this->autoRecords[$key] = match ($sectionType) {
                'teachers' => $this->autoTeachers($resolvedLimit, $filter),
                'subjects' => $this->autoCourses($resolvedLimit, $filter, $locale),
                'stages' => $this->autoStages($resolvedLimit, $locale),
                default => [],
            };
        }

        return $this->autoRecords[$key];
    }

    /**
     * @param  iterable<int, HomepageSection>  $sections
     */
    public function preloadSelectionRecords(iterable $sections): void
    {
        $stageIds = [];
        $teacherIds = [];
        $courseOrSubjectIds = [];

        foreach ($sections as $section) {
            $selection = $section->config['selection'] ?? null;
            if (! is_array($selection) || ($selection['mode'] ?? 'manual') !== 'manual') {
                continue;
            }
            $ids = [];
            foreach ($selection['record_ids'] ?? [] as $id) {
                $id = (int) $id;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
            match ($section->type) {
                'stages' => $stageIds = array_merge($stageIds, $ids),
                'teachers' => $teacherIds = array_merge($teacherIds, $ids),
                'subjects' => $courseOrSubjectIds = array_merge($courseOrSubjectIds, $ids),
                default => null,
            };
        }

        $stageIds = array_values(array_unique($stageIds));
        $teacherIds = array_values(array_unique($teacherIds));
        $courseOrSubjectIds = array_values(array_unique($courseOrSubjectIds));

        $this->recordMaps = [
            'stages' => $stageIds === [] ? [] : EducationalStage::query()
                ->whereIn('id', $stageIds)
                ->where('is_active', true)
                ->with('translations')
                ->get()
                ->keyBy('id')
                ->all(),
            'teachers' => $teacherIds === [] ? [] : User::query()
                ->whereIn('id', $teacherIds)
                ->where('role', 'teacher')
                ->where('approval_status', 'approved')
                ->where('is_active', true)
                ->get()
                ->keyBy('id')
                ->all(),
            'courses' => $courseOrSubjectIds === [] ? [] : Course::query()
                ->publiclyListed()
                ->whereIn('id', $courseOrSubjectIds)
                ->with(['translations', 'instructor:id,name'])
                ->get()
                ->keyBy('id')
                ->all(),
            'subjects' => $courseOrSubjectIds === [] ? [] : Subject::query()
                ->whereIn('id', $courseOrSubjectIds)
                ->where('is_active', true)
                ->with('translations')
                ->get()
                ->keyBy('id')
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function resolveRecord(string $sectionType, int $id, string $locale): ?array
    {
        if ($id <= 0) {
            return null;
        }

        if ($this->recordMaps !== null) {
            return match ($sectionType) {
                'stages' => $this->mapStage($this->recordMaps['stages'][$id] ?? null, $locale),
                'teachers' => $this->mapTeacher($this->recordMaps['teachers'][$id] ?? null),
                'subjects' => $this->mapCourse($this->recordMaps['courses'][$id] ?? null, $locale)
                    ?? $this->mapSubject($this->recordMaps['subjects'][$id] ?? null, $locale),
                default => null,
            };
        }

        return match ($sectionType) {
            'stages' => $this->mapStage(EducationalStage::query()->whereKey($id)->where('is_active', true)->with('translations')->first(), $locale),
            'teachers' => $this->mapTeacher(User::query()->whereKey($id)->where('role', 'teacher')->where('approval_status', 'approved')->where('is_active', true)->first()),
            'subjects' => $this->mapCourse(Course::query()->publiclyListed()->with(['translations', 'instructor:id,name'])->whereKey($id)->first(), $locale)
                ?? $this->mapSubject(Subject::query()->whereKey($id)->where('is_active', true)->with('translations')->first(), $locale),
            default => null,
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function autoTeachers(int $limit, array $filter): array
    {
        if (($filter['approved_only'] ?? false) !== true && $filter !== []) {
            // still default to approved teachers for public
        }

        return User::query()
            ->where('role', 'teacher')
            ->where('approval_status', 'approved')
            ->where('is_active', true)
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (User $u) => $this->mapTeacher($u))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function autoCourses(int $limit, array $filter, string $locale): array
    {
        $query = Course::query()->publiclyListed()->with(['translations', 'instructor:id,name']);
        if (($filter['published_only'] ?? false) === true) {
            $query->publiclyListed();
        }
        LocaleListing::constrainCourses($query, $locale);

        return $query
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get()
            ->map(fn (Course $c) => $this->mapCourse($c, $locale))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function autoStages(int $limit, string $locale): array
    {
        $query = EducationalStage::query()->where('is_active', true)->orderBy('sort_order');
        LocaleListing::constrainReference($query, $locale);

        return $query
            ->with('translations')
            ->limit($limit)
            ->get()
            ->map(fn (EducationalStage $s) => $this->mapStage($s, $locale))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function mapStage(?EducationalStage $stage, string $locale): ?array
    {
        if (! $stage) {
            return null;
        }

        $translation = $stage->translations->firstWhere('locale', $locale);
        $name = $translation?->name;
        if (! is_string($name) || trim($name) === '') {
            return null;
        }

        $description = $translation?->description;
        $description = is_string($description) ? trim($description) : '';

        return [
            'id' => $stage->id,
            'type' => 'educational_stage',
            'name' => $name,
            'description' => $description,
            'image_url' => $stage->image_url,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function mapTeacher(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        return [
            'id' => $user->id,
            'type' => 'teacher',
            'name' => $user->name,
            'profile_image' => $user->profile_image,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function mapSubject(?Subject $subject, string $locale): ?array
    {
        if (! $subject) {
            return null;
        }

        $name = $subject->translations->firstWhere('locale', $locale)?->name;
        if (! is_string($name) || trim($name) === '') {
            return null;
        }

        return [
            'id' => $subject->id,
            'type' => 'subject',
            'name' => $name,
            'image_url' => $subject->featured_image_url ?? null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function mapCourse(?Course $course, string $locale): ?array
    {
        if (! $course) {
            return null;
        }

        $title = $course->translations->firstWhere('locale', $locale)?->title;
        if (! is_string($title) || trim($title) === '') {
            return null;
        }

        return [
            'id' => $course->id,
            'type' => 'course',
            'title' => $title,
            'slug' => $course->slug,
            'price' => $course->price,
            'pricing_type' => $course->pricing_type,
            'thumbnail' => $course->thumbnail,
            'instructor' => $course->instructor ? [
                'id' => $course->instructor->id,
                'name' => $course->instructor->name,
            ] : null,
        ];
    }

    /**
     * @param  Collection<int, HomepageSection>  $sections
     */
    public function preloadForAdmin(Collection $sections, string $locale): void
    {
        $sections->loadMissing(['translations', 'items.translations']);
        $this->preloadSelectionRecords($sections);
    }
}
