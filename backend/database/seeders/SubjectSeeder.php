<?php

namespace Database\Seeders;

use App\Models\EducationalPath;
use App\Models\EducationalStage;
use App\Models\Subject;
use Database\Seeders\Concerns\WritesSeedTranslations;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    use WritesSeedTranslations;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->createCoreSubjects();
        $this->createAdditionalSubjects();
        $this->createScientificPathSubjects();
        $this->createLiteraturePathSubjects();
    }

    private function createCoreSubjects()
    {
        $stages = EducationalStage::all();
        $coreSubjects = [
            [
                'name' => 'Mathematics',
                'name_ar' => 'الرياضيات',
                'name_en' => 'Mathematics',
                'category' => 'Core',
                'sort_order' => 1,
            ],
            [
                'name' => 'Arabic Language',
                'name_ar' => 'اللغة العربية',
                'name_en' => 'Arabic Language',
                'category' => 'Core',
                'sort_order' => 2,
            ],
            [
                'name' => 'English Language',
                'name_ar' => 'اللغة الإنجليزية',
                'name_en' => 'English Language',
                'category' => 'Core',
                'sort_order' => 3,
            ],
            [
                'name' => 'Science',
                'name_ar' => 'العلوم',
                'name_en' => 'Science',
                'category' => 'Core',
                'sort_order' => 4,
            ],
            [
                'name' => 'Social Studies',
                'name_ar' => 'الدراسات الاجتماعية',
                'name_en' => 'Social Studies',
                'category' => 'Core',
                'sort_order' => 5,
            ],
        ];

        foreach ($stages as $stage) {
            foreach ($coreSubjects as $subject) {
                $this->createTranslatedSubject(array_merge($subject, [
                    'educational_stage_id' => $stage->id,
                ]));
            }
        }
    }

    private function createAdditionalSubjects()
    {
        $stages = EducationalStage::all();
        $additionalSubjects = [
            [
                'name' => 'Islamic Studies',
                'name_ar' => 'التربية الإسلامية',
                'name_en' => 'Islamic Studies',
                'category' => 'Additional',
                'sort_order' => 1,
            ],
            [
                'name' => 'Computer Science',
                'name_ar' => 'الحاسب الآلي',
                'name_en' => 'Computer Science',
                'category' => 'Additional',
                'sort_order' => 2,
            ],
            [
                'name' => 'Art & Music',
                'name_ar' => 'الفنون والموسيقى',
                'name_en' => 'Art & Music',
                'category' => 'Additional',
                'sort_order' => 3,
            ],
            [
                'name' => 'Physical Education',
                'name_ar' => 'التربية الرياضية',
                'name_en' => 'Physical Education',
                'category' => 'Additional',
                'sort_order' => 4,
            ],
        ];

        foreach ($stages as $stage) {
            foreach ($additionalSubjects as $subject) {
                $this->createTranslatedSubject(array_merge($subject, [
                    'educational_stage_id' => $stage->id,
                ]));
            }
        }
    }

    private function createScientificPathSubjects()
    {
        $secondaryStage = EducationalStage::where('name', 'Secondary School')->first();
        $scientificPath = EducationalPath::where('path_type', 'scientific')->first();

        if ($secondaryStage && $scientificPath) {
            $scientificSubjects = [
                [
                    'name' => 'Physics',
                    'name_ar' => 'الفيزياء',
                    'name_en' => 'Physics',
                    'category' => 'Scientific Path',
                    'sort_order' => 1,
                ],
                [
                    'name' => 'Chemistry',
                    'name_ar' => 'الكيمياء',
                    'name_en' => 'Chemistry',
                    'category' => 'Scientific Path',
                    'sort_order' => 2,
                ],
                [
                    'name' => 'Biology',
                    'name_ar' => 'الأحياء',
                    'name_en' => 'Biology',
                    'category' => 'Scientific Path',
                    'sort_order' => 3,
                ],
                [
                    'name' => 'Advanced Mathematics',
                    'name_ar' => 'الرياضيات المتقدمة',
                    'name_en' => 'Advanced Mathematics',
                    'category' => 'Scientific Path',
                    'sort_order' => 4,
                ],
                [
                    'name' => 'Computer Science',
                    'name_ar' => 'علوم الحاسب',
                    'name_en' => 'Computer Science',
                    'category' => 'Scientific Path',
                    'sort_order' => 5,
                ],
            ];

            foreach ($scientificSubjects as $subject) {
                $this->createTranslatedSubject(array_merge($subject, [
                    'educational_stage_id' => $secondaryStage->id,
                    'path_id' => $scientificPath->id,
                ]));
            }
        }
    }

    private function createLiteraturePathSubjects()
    {
        $secondaryStage = EducationalStage::where('name', 'Secondary School')->first();
        $literaturePath = EducationalPath::where('path_type', 'literature')->first();

        if ($secondaryStage && $literaturePath) {
            $literatureSubjects = [
                [
                    'name' => 'Arabic Literature',
                    'name_ar' => 'الأدب العربي',
                    'name_en' => 'Arabic Literature',
                    'category' => 'Literature Path',
                    'sort_order' => 1,
                ],
                [
                    'name' => 'English Literature',
                    'name_ar' => 'الأدب الإنجليزي',
                    'name_en' => 'English Literature',
                    'category' => 'Literature Path',
                    'sort_order' => 2,
                ],
                [
                    'name' => 'History',
                    'name_ar' => 'التاريخ',
                    'name_en' => 'History',
                    'category' => 'Literature Path',
                    'sort_order' => 3,
                ],
                [
                    'name' => 'Geography',
                    'name_ar' => 'الجغرافيا',
                    'name_en' => 'Geography',
                    'category' => 'Literature Path',
                    'sort_order' => 4,
                ],
                [
                    'name' => 'Philosophy',
                    'name_ar' => 'الفلسفة',
                    'name_en' => 'Philosophy',
                    'category' => 'Literature Path',
                    'sort_order' => 5,
                ],
                [
                    'name' => 'Economics',
                    'name_ar' => 'الاقتصاد',
                    'name_en' => 'Economics',
                    'category' => 'Literature Path',
                    'sort_order' => 6,
                ],
            ];

            foreach ($literatureSubjects as $subject) {
                $this->createTranslatedSubject(array_merge($subject, [
                    'educational_stage_id' => $secondaryStage->id,
                    'path_id' => $literaturePath->id,
                ]));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $subject
     */
    private function createTranslatedSubject(array $subject): void
    {
        $arabic = $subject['name_ar'];
        $english = $subject['name_en'];
        unset($subject['name_ar'], $subject['name_en']);
        $subject['name'] = $arabic;
        $created = Subject::create($subject);
        $this->writeSeedTranslations($created, ['name' => $arabic], ['name' => $english]);
    }
} 