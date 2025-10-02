<?php

namespace Database\Seeders;

use App\Models\SchoolType;
use Illuminate\Database\Seeder;

class SchoolTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $schoolTypes = [
            [
                'name' => 'International Schools',
                'name_ar' => 'المدارس الدولية',
                'name_en' => 'International Schools',
                'category' => 'International',
                'teaching_language' => 'English',
                'description_ar' => 'مدارس تتبع مناهج دولية مثل الأمريكية والبريطانية والفرنسية والألمانية والبكالوريا الدولية',
                'description_en' => 'Schools following international curricula such as American, British, French, German, and International Baccalaureate',
            ],
            [
                'name' => 'National Schools',
                'name_ar' => 'المدارس القومية',
                'name_en' => 'National Schools',
                'category' => 'National',
                'teaching_language' => 'Arabic',
                'description_ar' => 'مدارس تتبع المنهج المصري باللغة العربية',
                'description_en' => 'Schools following the Egyptian curriculum in Arabic',
            ],
            [
                'name' => 'Official Language Schools',
                'name_ar' => 'مدارس اللغات الرسمية',
                'name_en' => 'Official Language Schools',
                'category' => 'Official Language',
                'teaching_language' => 'Arabic',
                'description_ar' => 'مدارس اللغات الرسمية التي تدرس باللغة العربية مع التركيز على اللغات الأجنبية',
                'description_en' => 'Official language schools that teach in Arabic with focus on foreign languages',
            ],
        ];

        foreach ($schoolTypes as $type) {
            SchoolType::create($type);
        }
    }
} 