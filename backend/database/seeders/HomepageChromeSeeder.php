<?php

namespace Database\Seeders;

use App\Models\EducationalStage;
use App\Models\HomepageItem;
use App\Models\HomepageSection;
use App\Models\LayoutRegion;
use App\Models\LayoutVariant;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Services\SettingsService;
use Database\Seeders\Concerns\WritesSeedTranslations;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HomepageChromeSeeder extends Seeder
{
    use WritesSeedTranslations;

    public function run(): void
    {
        DB::transaction(function () {
            $regions = $this->seedRegions();
            $menus = $this->seedMenus();
            $this->seedLayoutVariants($regions, $menus);
            $this->seedHomepageSections();
        });
    }

    /**
     * @return array<string, LayoutRegion>
     */
    private function seedRegions(): array
    {
        $header = LayoutRegion::updateOrCreate(
            ['key' => 'header'],
            ['name' => 'Header'],
        );
        $footer = LayoutRegion::updateOrCreate(
            ['key' => 'footer'],
            ['name' => 'Footer'],
        );

        return ['header' => $header, 'footer' => $footer];
    }

    /**
     * @return array<string, Menu>
     */
    private function seedMenus(): array
    {
        $primary = Menu::updateOrCreate(
            ['key' => 'primary'],
            ['name' => 'Primary navigation', 'description' => 'Desktop header'],
        );
        $mobile = Menu::updateOrCreate(
            ['key' => 'mobile'],
            ['name' => 'Mobile navigation', 'description' => 'Mobile header'],
        );
        $footerSocial = Menu::updateOrCreate(
            ['key' => 'footer_social'],
            ['name' => 'Footer social links', 'description' => 'Social network URLs'],
        );
        $footerLegal = Menu::updateOrCreate(
            ['key' => 'footer_legal'],
            ['name' => 'Footer legal links', 'description' => 'Privacy, terms, and support pages'],
        );

        $this->seedPrimaryMenu($primary);
        $this->seedMobileMenu($mobile);
        $this->seedFooterSocialMenu($footerSocial);
        $this->seedFooterLegalMenu($footerLegal);

        return [
            'primary' => $primary,
            'mobile' => $mobile,
            'footer_social' => $footerSocial,
            'footer_legal' => $footerLegal,
        ];
    }

    private function seedPrimaryMenu(Menu $menu): void
    {
        $menu->items()->delete();

        $coursesParent = $this->createMenuItem($menu, null, 10, 'page', 'courses', null, [], [
            'ar' => 'الدورات',
            'en' => 'Courses',
        ]);

        $stageSort = 1;
        foreach ($this->catalogStageIds() as $stageId) {
            $this->createMenuItem($menu, $coursesParent->id, $stageSort++, 'stage', (string) $stageId, null, [], [
                'ar' => '',
                'en' => '',
            ], useStageLabels: true, stageId: $stageId);
        }

        $this->createMenuItem($menu, null, 20, 'page', 'teachers', null, [], [
            'ar' => 'المعلمون',
            'en' => 'Teachers',
        ]);
        $this->createMenuItem($menu, null, 30, 'page', 'about', null, [], [
            'ar' => 'من نحن',
            'en' => 'About',
        ]);
        $this->createMenuItem($menu, null, 40, 'page', 'contact', null, [], [
            'ar' => 'اتصل بنا',
            'en' => 'Contact',
        ]);
    }

    private function seedMobileMenu(Menu $menu): void
    {
        $menu->items()->delete();

        $this->createMenuItem($menu, null, 10, 'page', 'home', null, [], [
            'ar' => 'الرئيسية',
            'en' => 'Home',
        ]);
        $this->createMenuItem($menu, null, 20, 'page', 'courses', null, [], [
            'ar' => 'الدورات',
            'en' => 'Courses',
        ]);
        $this->createMenuItem($menu, null, 30, 'page', 'teachers', null, [], [
            'ar' => 'المعلمون',
            'en' => 'Teachers',
        ]);
        $this->createMenuItem($menu, null, 40, 'page', 'courses', null, [], [
            'ar' => 'المراحل التعليمية',
            'en' => 'Educational stages',
        ]);
        $this->createMenuItem($menu, null, 50, 'page', 'about', null, [], [
            'ar' => 'من نحن',
            'en' => 'About',
        ]);
        $this->createMenuItem($menu, null, 60, 'page', 'contact', null, [], [
            'ar' => 'اتصل بنا',
            'en' => 'Contact',
        ]);
    }

    private function seedFooterSocialMenu(Menu $menu): void
    {
        $menu->items()->delete();
        $settings = app(SettingsService::class);

        $networks = [
            ['provider' => 'facebook', 'key' => 'social_facebook', 'ar' => 'فيسبوك', 'en' => 'Facebook'],
            ['provider' => 'x', 'key' => 'social_x', 'ar' => 'X', 'en' => 'X'],
            ['provider' => 'youtube', 'key' => 'social_youtube', 'ar' => 'يوتيوب', 'en' => 'YouTube'],
            ['provider' => 'instagram', 'key' => 'social_instagram', 'ar' => 'إنستغرام', 'en' => 'Instagram'],
        ];

        $sort = 1;
        foreach ($networks as $network) {
            $url = (string) $settings->get($network['key'], '');
            $this->createMenuItem($menu, null, $sort++, 'custom', null, $url !== '' ? $url : 'https://example.com', [
                'provider' => $network['provider'],
            ], [
                'ar' => $network['ar'],
                'en' => $network['en'],
            ]);
        }
    }

    private function seedFooterLegalMenu(Menu $menu): void
    {
        $menu->items()->delete();

        $pages = [
            ['ref' => 'privacy', 'ar' => 'سياسة الخصوصية', 'en' => 'Privacy Policy'],
            ['ref' => 'terms', 'ar' => 'شروط الخدمة', 'en' => 'Terms of Service'],
            ['ref' => 'contact', 'ar' => 'اتصل بنا', 'en' => 'Contact'],
            ['ref' => 'about', 'ar' => 'من نحن', 'en' => 'About'],
            ['ref' => 'faq', 'ar' => 'الأسئلة الشائعة', 'en' => 'FAQ'],
            ['ref' => 'help', 'ar' => 'المساعدة', 'en' => 'Help'],
        ];

        $sort = 1;
        foreach ($pages as $page) {
            $this->createMenuItem($menu, null, $sort++, 'page', $page['ref'], null, [], [
                'ar' => $page['ar'],
                'en' => $page['en'],
            ]);
        }
    }

    /**
     * @param  array<string, Menu>  $menus
     * @param  array<string, LayoutRegion>  $regions
     */
    private function seedLayoutVariants(array $regions, array $menus): void
    {
        $headerVariant = LayoutVariant::updateOrCreate(
            ['layout_region_id' => $regions['header']->id, 'name' => 'Default header'],
            [
                'is_active' => true,
                'sort_order' => 1,
                'style' => ['sticky' => true, 'transparent' => false],
                'config' => [
                    'primary_menu_id' => $menus['primary']->id,
                    'mobile_menu_id' => $menus['mobile']->id,
                ],
            ],
        );
        LayoutVariant::query()
            ->where('layout_region_id', $regions['header']->id)
            ->where('id', '!=', $headerVariant->id)
            ->update(['is_active' => false]);

        $this->writeSeedTranslations($headerVariant, ['tagline' => null], ['tagline' => null]);

        $footerVariant = LayoutVariant::updateOrCreate(
            ['layout_region_id' => $regions['footer']->id, 'name' => 'Default footer'],
            [
                'is_active' => true,
                'sort_order' => 1,
                'style' => ['dark' => true],
                'config' => [
                    'social_menu_id' => $menus['footer_social']->id,
                    'legal_menu_id' => $menus['footer_legal']->id,
                ],
            ],
        );
        LayoutVariant::query()
            ->where('layout_region_id', $regions['footer']->id)
            ->where('id', '!=', $footerVariant->id)
            ->update(['is_active' => false]);

        $this->writeSeedTranslations($footerVariant, ['footer_line' => null], ['footer_line' => null]);
    }

    private function seedHomepageSections(): void
    {
        $stageIds = $this->catalogStageIds();

        $sections = [
            [
                'key' => 'hero',
                'type' => 'hero',
                'sort_order' => 1,
                'config' => [
                    'primary_button_route' => '/courses',
                    'secondary_button_route' => '/register',
                    'video_url' => '',
                ],
                'ar' => [
                    'title' => 'LearnOnCue - بوابتك للتميز',
                    'subtitle' => 'منصة تعليمية شاملة للمدارس المصرية مع معلمين خبراء وتعلم مرن',
                    'primary_button_label' => 'تصفح الدورات',
                    'secondary_button_label' => 'انضم كمعلم',
                ],
                'en' => [
                    'title' => 'LearnOnCue - Your Gateway to Excellence',
                    'subtitle' => 'Comprehensive educational platform for Egyptian schools with expert teachers and flexible learning',
                    'primary_button_label' => 'Browse Courses',
                    'secondary_button_label' => 'Join as a teacher',
                ],
            ],
            [
                'key' => 'stages',
                'type' => 'stages',
                'sort_order' => 2,
                'config' => [
                    'selection' => [
                        'mode' => 'manual',
                        'record_ids' => $stageIds,
                        'filter' => [],
                        'limit' => null,
                    ],
                ],
                'ar' => ['title' => 'المراحل التعليمية'],
                'en' => ['title' => 'Educational stages'],
            ],
            [
                'key' => 'subjects',
                'type' => 'subjects',
                'sort_order' => 3,
                'config' => [
                    'selection' => [
                        'mode' => 'auto',
                        'record_ids' => [],
                        'filter' => ['published_only' => true],
                        'limit' => 6,
                    ],
                ],
                'ar' => ['title' => 'الدورات المميزة'],
                'en' => ['title' => 'Featured Courses'],
            ],
            [
                'key' => 'teachers',
                'type' => 'teachers',
                'sort_order' => 4,
                'config' => [
                    'selection' => [
                        'mode' => 'auto',
                        'record_ids' => [],
                        'filter' => ['approved_only' => true],
                        'limit' => 8,
                    ],
                ],
                'ar' => ['title' => 'معلمون معتمدون', 'primary_button_label' => 'كل المعلمين'],
                'en' => ['title' => 'Certified teachers', 'primary_button_label' => 'All teachers'],
            ],
            [
                'key' => 'features',
                'type' => 'features',
                'sort_order' => 5,
                'config' => [],
                'ar' => ['title' => 'لماذا LearnOnCue؟'],
                'en' => ['title' => 'Why LearnOnCue?'],
                'items' => [
                    [
                        'ar' => ['title' => 'دروس مسجلة', 'description' => 'شاهد الدروس في أي وقت مع متابعة تقدمك.'],
                        'en' => ['title' => 'Recorded lessons', 'description' => 'Watch lessons anytime while tracking your progress.'],
                    ],
                    [
                        'ar' => ['title' => 'اختبارات', 'description' => 'اختبارات مرتبطة بالدورات لقياس الفهم.'],
                        'en' => ['title' => 'Quizzes', 'description' => 'Course-linked quizzes to measure understanding.'],
                    ],
                    [
                        'ar' => ['title' => 'دورات يملكها المعلمون', 'description' => 'كل دورة يديرها معلمها المعتمد.'],
                        'en' => ['title' => 'Teacher-owned courses', 'description' => 'Each course is managed by its certified instructor.'],
                    ],
                    [
                        'ar' => ['title' => 'طلب دفع يدوي', 'description' => 'الاشتراك في الدورات المدفوعة عبر طلب دفع يراجعه المعلم أو الإدارة.'],
                        'en' => ['title' => 'Manual payment requests', 'description' => 'Paid courses use payment requests reviewed by the teacher or admin.'],
                    ],
                ],
            ],
        ];

        foreach ($sections as $definition) {
            $items = $definition['items'] ?? null;
            $ar = $definition['ar'];
            $en = $definition['en'];

            $section = HomepageSection::updateOrCreate(
                ['key' => $definition['key']],
                [
                    'type' => $definition['type'],
                    'sort_order' => $definition['sort_order'],
                    'is_visible' => true,
                    'config' => $definition['config'],
                ],
            );

            $this->writeSeedTranslations($section, $ar, $en);

            if (is_array($items)) {
                $section->items()->delete();
                $sort = 1;
                foreach ($items as $itemDef) {
                    $item = HomepageItem::create([
                        'homepage_section_id' => $section->id,
                        'sort_order' => $sort++,
                        'is_visible' => true,
                    ]);
                    $this->writeSeedTranslations($item, $itemDef['ar'], $itemDef['en']);
                }
            }
        }
    }

    /**
     * @return list<int>
     */
    private function catalogStageIds(): array
    {
        $stages = EducationalStage::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        if ($stages->count() >= 4) {
            return $stages->slice(1, 3)->pluck('id')->all();
        }

        return $stages->take(3)->pluck('id')->all();
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array{ar: string, en: string}  $labels
     */
    private function createMenuItem(
        Menu $menu,
        ?int $parentId,
        int $sortOrder,
        string $targetType,
        ?string $targetRef,
        ?string $customUrl,
        array $config,
        array $labels,
        bool $useStageLabels = false,
        ?int $stageId = null,
    ): MenuItem {
        if ($useStageLabels && $stageId) {
            $stage = EducationalStage::with('translations')->find($stageId);
            if ($stage) {
                $labels['ar'] = (string) ($stage->translations->firstWhere('locale', 'ar')?->name ?? $stage->name);
                $labels['en'] = (string) ($stage->translations->firstWhere('locale', 'en')?->name ?? $stage->name);
            }
        }

        $item = MenuItem::create([
            'menu_id' => $menu->id,
            'parent_id' => $parentId,
            'sort_order' => $sortOrder,
            'is_visible' => true,
            'target_type' => $targetType,
            'target_ref' => $targetRef,
            'custom_url' => $customUrl,
            'config' => $config ?: null,
        ]);

        $this->writeSeedTranslations($item, ['label' => $labels['ar']], ['label' => $labels['en']]);

        return $item;
    }
}