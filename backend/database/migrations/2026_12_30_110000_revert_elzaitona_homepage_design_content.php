<?php

use App\Support\PublicCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Removes the mockup content written by 2026_12_30_100000 and restores the menus
 * it replaced. Anything an admin has edited since then is left alone.
 */
return new class extends Migration
{
    /** @var list<array{0: string, 1: string, 2: string, 3: string}> */
    private const ORIGINAL_MENU = [
        ['page', 'courses', 'الدورات', 'Courses'],
        ['page', 'teachers', 'المعلمون', 'Teachers'],
        ['page', 'contact', 'اتصل بنا', 'Contact'],
    ];

    /** @var array<string, list<array{0: string, 1: string, 2: string}>> */
    private const INJECTED_MENUS = [
        'primary' => [
            ['page', 'home', 'الرئيسية'],
            ['page', 'courses', 'الكورسات'],
            ['custom', '/#teachers', 'عن المعلم'],
            ['custom', '/courses?sort=price_low', 'الأسعار'],
            ['page', 'about', 'من نحن'],
            ['page', 'contact', 'تواصل معنا'],
        ],
        'mobile' => [
            ['page', 'home', 'الرئيسية'],
            ['page', 'courses', 'الكورسات'],
            ['custom', '/#teachers', 'عن المعلم'],
            ['custom', '/#courses', 'المراحل التعليمية'],
            ['page', 'about', 'من نحن'],
            ['page', 'contact', 'تواصل معنا'],
        ],
    ];

    public function up(): void
    {
        DB::transaction(function () {
            DB::table('homepage_section_translations')
                ->whereIn('homepage_section_id', DB::table('homepage_sections')->where('type', 'teachers')->select('id'))
                ->where('locale', 'ar')
                ->where('badge', 'متابعة شخصية')
                ->where('subtitle', 'من بداية التعلم حتى التقدم')
                ->update(['badge' => '', 'subtitle' => '']);

            $this->clearConfig('teachers', 'primary_button_route', '/courses');
            $this->clearConfig('stages', 'primary_button_route', '/register');
            $this->clearConfig('features', 'image_url', '/images/elzaitona-corner.webp');

            foreach (self::INJECTED_MENUS as $key => $injected) {
                $this->restoreMenu($key, $injected);
            }

            PublicCache::bump();
        });
    }

    public function down(): void
    {
        // Rolling back must not put the mockup content back over dashboard data.
    }

    private function clearConfig(string $type, string $key, string $value): void
    {
        foreach (DB::table('homepage_sections')->where('type', $type)->get(['id', 'config']) as $section) {
            $config = json_decode((string) $section->config, true) ?: [];
            if (($config[$key] ?? null) !== $value) {
                continue;
            }
            unset($config[$key]);
            DB::table('homepage_sections')->where('id', $section->id)->update(['config' => json_encode($config)]);
        }
    }

    /** @param list<array{0: string, 1: string, 2: string}> $injected */
    private function restoreMenu(string $key, array $injected): void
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

        if ($current !== $injected) {
            return;
        }

        $locales = DB::table('site_languages')->pluck('code')->all();
        $now = now();

        DB::table('menu_items')->where('menu_id', $menuId)->delete();

        foreach (self::ORIGINAL_MENU as $index => [$type, $target, $ar, $en]) {
            $itemId = DB::table('menu_items')->insertGetId([
                'menu_id' => $menuId,
                'sort_order' => ($index + 1) * 10,
                'is_visible' => true,
                'target_type' => $type,
                'target_ref' => $target,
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
