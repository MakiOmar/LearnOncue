<?php

namespace Database\Seeders;

use App\Models\EducationalPath;
use App\Models\EducationalStage;
use Database\Seeders\Concerns\WritesSeedTranslations;
use Illuminate\Database\Seeder;

class EducationalPathSeeder extends Seeder
{
    use WritesSeedTranslations;

    public function run(): void
    {
        $secondaryStage = EducationalStage::query()->where('sort_order', 4)->first();

        if ($secondaryStage) {
            $paths = [
                [
                    'name' => 'القسم العلمي',
                    'name_en' => 'Scientific Path',
                    'educational_stage_id' => $secondaryStage->id,
                    'path_type' => 'scientific',
                ],
                [
                    'name' => 'القسم الأدبي',
                    'name_en' => 'Literature Path',
                    'educational_stage_id' => $secondaryStage->id,
                    'path_type' => 'literature',
                ],
            ];

            foreach ($paths as $path) {
                $english = $path['name_en'];
                unset($path['name_en']);
                $created = EducationalPath::create($path);
                $this->writeSeedTranslations($created, ['name' => $path['name']], ['name' => $english]);
            }
        }
    }
}
