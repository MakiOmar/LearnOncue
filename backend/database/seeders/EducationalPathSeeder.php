<?php

namespace Database\Seeders;

use App\Models\EducationalPath;
use App\Models\EducationalStage;
use Illuminate\Database\Seeder;

class EducationalPathSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $secondaryStage = EducationalStage::where('name', 'Secondary School')->first();

        if ($secondaryStage) {
            $paths = [
                [
                    'name' => 'Scientific Path',
                    'name_ar' => 'القسم العلمي',
                    'name_en' => 'Scientific Path',
                    'educational_stage_id' => $secondaryStage->id,
                    'path_type' => 'scientific',
                ],
                [
                    'name' => 'Literature Path',
                    'name_ar' => 'القسم الأدبي',
                    'name_en' => 'Literature Path',
                    'educational_stage_id' => $secondaryStage->id,
                    'path_type' => 'literature',
                ],
            ];

            foreach ($paths as $path) {
                EducationalPath::create($path);
            }
        }
    }
} 