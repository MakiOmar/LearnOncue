<?php

use App\Support\PublicCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fills the design content that had no home before this release. It only touches
 * installations already authored with the Elzaitona copy, and never overwrites
 * values or menus an admin has customised.
 */
return new class extends Migration
{
    private const TEACHER_TITLE = 'تعليم يراعي مستواك، ومعلم يتابع تقدمك';

    private const BADGE = 'متابعة شخصية';

    private const BADGE_SUBTITLE = 'من بداية التعلم حتى التقدم';

    private const CORNER_IMAGE = '/images/elzaitona-corner.webp';

    /** @var list<array{0: string, 1: string, 2: string, 3: string}> */
    private const DEFAULT_MENU = [
        ['page', 'courses', 'الدورات', 'Courses'],
        ['page', 'teachers', 'المعلمون', 'Teachers'],
        ['page', 'contact', 'اتصل بنا', 'Contact'],
    ];

    /** @var array<string, list<array{0: string, 1: string, 2: string, 3: string}>> */
    private const DESIGN_MENUS = [
        'primary' => [
            ['page', 'home', 'الرئيسية', 'Home'],
            ['page', 'courses', 'الكورسات', 'Courses'],
            ['custom', '/#teachers', 'عن المعلم', 'About the teacher'],
            ['custom', '/courses?sort=price_low', 'الأسعار', 'Pricing'],
            ['page', 'about', 'من نحن', 'About us'],
            ['page', 'contact', 'تواصل معنا', 'Contact us'],
        ],
        'mobile' => [
            ['page', 'home', 'الرئيسية', 'Home'],
            ['page', 'courses', 'الكورسات', 'Courses'],
            ['custom', '/#teachers', 'عن المعلم', 'About the teacher'],
            ['custom', '/#courses', 'المراحل التعليمية', 'Educational stages'],
            ['page', 'about', 'من نحن', 'About us'],
            ['page', 'contact', 'تواصل معنا', 'Contact us'],
        ],
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $teachers = $this->findSection('teachers', 'title', self::TEACHER_TITLE);
            if ($teachers === null) {
                return;
            }

            if (trim((string) $teachers->badge) === '') {
                DB::table('homepage_section_translations')->where('id', $teachers->translation_id)->update([
                    'badge' => self::BADGE,
                    'subtitle' => trim((string) $teachers->subtitle) === '' ? self::BADGE_SUBTITLE : $teachers->subtitle,
                ]);
            }
            if ($teachers->primary_button_label === 'تعرّف على البرامج التعليمية') {
                $this->fillConfig($teachers, 'primary_button_route', '/courses');
            }

            $stages = $this->findSection('stages', 'primary_button_label', 'اشترك الآن');
            if ($stages !== null) {
                $this->fillConfig($stages, 'primary_button_route', '/register');
            }

            $features = DB::table('homepage_sections')->where('type', 'features')->orderBy('sort_order')->first();
            if ($features !== null) {
                $this->fillConfig($features, 'image_url', self::CORNER_IMAGE);
            }

            foreach (self::DESIGN_MENUS as $key => $items) {
                $this->swapMenu($key, self::DEFAULT_MENU, $items);
            }

            PublicCache::bump();
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $teachers = $this->findSection('teachers', 'title', self::TEACHER_TITLE);
            if ($teachers === null) {
                return;
            }

            if ($teachers->badge === self::BADGE) {
                DB::table('homepage_section_translations')->where('id', $teachers->translation_id)->update([
                    'badge' => '',
                    'subtitle' => $teachers->subtitle === self::BADGE_SUBTITLE ? '' : $teachers->subtitle,
                ]);
            }
            $this->clearConfig($teachers, 'primary_button_route', '/courses');

            $stages = $this->findSection('stages', 'primary_button_label', 'اشترك الآن');
            if ($stages !== null) {
                $this->clearConfig($stages, 'primary_button_route', '/register');
            }

            $features = DB::table('homepage_sections')->where('type', 'features')->orderBy('sort_order')->first();
            if ($features !== null) {
                $this->clearConfig($features, 'image_url', self::CORNER_IMAGE);
            }

            foreach (self::DESIGN_MENUS as $key => $items) {
                $this->swapMenu($key, $items, self::DEFAULT_MENU);
            }

            PublicCache::bump();
        });
    }

    private function findSection(string $type, string $column, string $value): ?object
    {
        return DB::table('homepage_sections as s')
            ->join('homepage_section_translations as t', 't.homepage_section_id', '=', 's.id')
            ->where('s.type', $type)
            ->where('t.locale', 'ar')
            ->where("t.{$column}", $value)
            ->orderBy('s.sort_order')
            ->first(['s.id', 's.config', 't.id as translation_id', 't.badge', 't.subtitle', 't.primary_button_label']);
    }

    private function fillConfig(object $section, string $key, string $value): void
    {
        $config = json_decode((string) $section->config, true) ?: [];
        if (trim((string) ($config[$key] ?? '')) !== '') {
            return;
        }
        $config[$key] = $value;
        $this->writeConfig($section, $config);
    }

    private function clearConfig(object $section, string $key, string $value): void
    {
        $config = json_decode((string) $section->config, true) ?: [];
        if (($config[$key] ?? null) !== $value) {
            return;
        }
        unset($config[$key]);
        $this->writeConfig($section, $config);
    }

    /** @param array<string, mixed> $config */
    private function writeConfig(object $section, array $config): void
    {
        $section->config = json_encode($config);
        DB::table('homepage_sections')->where('id', $section->id)->update(['config' => $section->config]);
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string, 3: string}>  $from
     * @param  list<array{0: string, 1: string, 2: string, 3: string}>  $to
     */
    private function swapMenu(string $key, array $from, array $to): void
    {
        $menuId = DB::table('menus')->where('key', $key)->value('id');
        if ($menuId === null) {
            return;
        }

        $current = DB::table('menu_items as i')
            ->leftJoin('menu_item_translations as t', function ($join) {
                $join->on('t.menu_item_id', '=', 'i.id')->where('t.locale', 'ar');
            })
            ->where('i.menu_id', $menuId)
            ->orderBy('i.sort_order')
            ->get(['i.target_type', 'i.target_ref', 'i.custom_url', 'i.parent_id', 'i.is_visible', 't.label'])
            ->map(fn ($row) => $row->parent_id === null && $row->is_visible
                ? [$row->target_type, $row->target_type === 'custom' ? $row->custom_url : $row->target_ref, $row->label]
                : null)
            ->all();

        if ($current !== array_map(fn (array $item) => array_slice($item, 0, 3), $from)) {
            return;
        }

        $locales = DB::table('site_languages')->pluck('code')->all();
        $now = now();

        DB::table('menu_items')->where('menu_id', $menuId)->delete();

        foreach ($to as $index => [$type, $target, $ar, $en]) {
            $itemId = DB::table('menu_items')->insertGetId([
                'menu_id' => $menuId,
                'sort_order' => ($index + 1) * 10,
                'is_visible' => true,
                'target_type' => $type,
                'target_ref' => $type === 'page' ? $target : null,
                'custom_url' => $type === 'custom' ? $target : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (['ar' => $ar, 'en' => $en] as $locale => $label) {
                if (in_array($locale, $locales, true)) {
                    DB::table('menu_item_translations')->insert([
                        'menu_item_id' => $itemId,
                        'locale' => $locale,
                        'label' => $label,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }
};
