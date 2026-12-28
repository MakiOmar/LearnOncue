<?php

namespace Database\Seeders;

use App\Models\SchoolType;
use Database\Seeders\Concerns\WritesSeedTranslations;
use Illuminate\Database\Seeder;

class SchoolTypeSeeder extends Seeder
{
    use WritesSeedTranslations;

    public function run(): void
    {
        $schoolTypes = [
            [
                'name' => 'المدارس الدولية',
                'name_en' => 'International Schools',
                'category' => 'International',
                'teaching_language' => 'English',
                'description_ar' => 'مدارس تتبع مناهج دولية مثل الأمريكية والبريطانية والفرنسية والألمانية والبكالوريا الدولية',
                'description_en' => 'Schools following international curricula such as American, British, French, German, and International Baccalaureate',
            ],
            [
                'name' => 'المدارس القومية',
                'name_en' => 'National Schools',
                'category' => 'National',
                'teaching_language' => 'Arabic',
                'description_ar' => 'مدارس تتبع المنهج المصري باللغة العربية',
                'description_en' => 'Schools following the Egyptian curriculum in Arabic',
            ],
            [
                'name' => 'مدارس اللغات الرسمية',
                'name_en' => 'Official Language Schools',
                'category' => 'Official Language',
                'teaching_language' => 'Arabic',
                'description_ar' => 'مدارس اللغات الرسمية التي تدرس باللغة العربية مع التركيز على اللغات الأجنبية',
                'description_en' => 'Official language schools that teach in Arabic with focus on foreign languages',
            ],
        ];

        foreach ($schoolTypes as $type) {
            $created = SchoolType::create([
                'name' => $type['name'],
                'category' => $type['category'],
                'teaching_language' => $type['teaching_language'],
            ]);
            $this->writeSeedTranslations(
                $created,
                ['name' => $type['name'], 'description' => $type['description_ar']],
                ['name' => $type['name_en'], 'description' => $type['description_en']],
            );
        }
    }
}
