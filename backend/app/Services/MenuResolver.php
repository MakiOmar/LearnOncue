<?php

namespace App\Services;

use App\Models\Course;
use App\Models\EducationalStage;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Support\LocaleListing;
use App\Support\SitePageRegistry;
use Illuminate\Support\Collection;

class MenuResolver
{
    /**
     * @return list<array<string, mixed>>
     */
    public function resolveMenu(Menu $menu, string $locale): array
    {
        $menu->loadMissing([
            'rootItems.translations',
            'rootItems.children.translations',
        ]);

        $roots = $menu->rootItems
            ->where('is_visible', true)
            ->sortBy('sort_order')
            ->values();

        $items = [];
        foreach ($roots as $item) {
            $resolved = $this->resolveItem($item, $locale, false);
            if ($resolved === null) {
                continue;
            }
            $children = $item->children
                ->where('is_visible', true)
                ->sortBy('sort_order')
                ->values()
                ->map(fn (MenuItem $child) => $this->resolveItem($child, $locale, true))
                ->filter()
                ->values()
                ->all();
            if ($children !== []) {
                $resolved['children'] = $children;
            }
            $items[] = $resolved;
        }

        return $items;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveItem(MenuItem $item, string $locale, bool $isChild): ?array
    {
        $label = trim((string) $item->translations->firstWhere('locale', $locale)?->label);

        if ($item->target_type === 'stage') {
            $stage = $this->resolveStage((int) $item->target_ref, $locale);
            if ($stage === null) {
                return null;
            }
            if ($label === '') {
                $label = $stage['name'];
            }

            return [
                'id' => $item->id,
                'label' => $label,
                'href' => '/courses?educational_stage_id='.$stage['id'],
                'target_type' => 'stage',
                'provider' => null,
            ];
        }

        if ($label === '') {
            return null;
        }

        return match ($item->target_type) {
            'page' => $this->resolvePageItem($item, $label),
            'course' => $this->resolveCourseItem($item, $label, $locale),
            'custom' => $this->resolveCustomItem($item, $label),
            default => null,
        };
    }

    private function resolvePageItem(MenuItem $item, string $label): ?array
    {
        $path = SitePageRegistry::pathFor($item->target_ref);
        if ($path === null) {
            return null;
        }

        return [
            'id' => $item->id,
            'label' => $label,
            'href' => $path,
            'target_type' => 'page',
            'provider' => null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveCourseItem(MenuItem $item, string $label, string $locale): ?array
    {
        $course = Course::query()
            ->with('translations')
            ->where('id', $item->target_ref)
            ->where('status', 'published')
            ->first();

        if (! $course) {
            return null;
        }

        $title = $course->translations->firstWhere('locale', $locale)?->title;
        if (! is_string($title) || trim($title) === '') {
            return null;
        }

        return [
            'id' => $item->id,
            'label' => $label,
            'href' => '/courses/'.$course->slug,
            'target_type' => 'course',
            'provider' => null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveCustomItem(MenuItem $item, string $label): ?array
    {
        $url = trim((string) $item->custom_url);
        if ($url === '') {
            return null;
        }

        return [
            'id' => $item->id,
            'label' => $label,
            'href' => $url,
            'target_type' => 'custom',
            'provider' => $item->config['provider'] ?? null,
        ];
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private function resolveStage(int $stageId, string $locale): ?array
    {
        if ($stageId <= 0) {
            return null;
        }

        $query = EducationalStage::query()->whereKey($stageId)->where('is_active', true);
        LocaleListing::constrainReference($query);

        $stage = $query->with('translations')->first();
        if (! $stage) {
            return null;
        }

        $name = $stage->translations->firstWhere('locale', $locale)?->name;
        if (! is_string($name) || trim($name) === '') {
            return null;
        }

        return [
            'id' => $stage->id,
            'name' => $name,
        ];
    }

    /**
     * @param  Collection<int, MenuItem>  $items
     * @return list<array<string, mixed>>
     */
    public function resolveFlat(Collection $items, string $locale): array
    {
        return $items
            ->map(fn (MenuItem $item) => $this->resolveItem($item, $locale, false))
            ->filter()
            ->values()
            ->all();
    }
}