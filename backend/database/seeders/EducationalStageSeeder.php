<?php

namespace Database\Seeders;

use App\Models\EducationalStage;
use Illuminate\Database\Seeder;

class EducationalStageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stages = [
            [
                'name' => 'Kindergarten',
                'name_ar' => 'رياض الأطفال',
                'name_en' => 'Kindergarten',
                'age_min' => 3,
                'age_max' => 5,
                'sort_order' => 1,
                'education_type' => 'k12',
            ],
            [
                'name' => 'Primary School',
                'name_ar' => 'المرحلة الابتدائية',
                'name_en' => 'Primary School',
                'age_min' => 6,
                'age_max' => 12,
                'sort_order' => 2,
                'education_type' => 'k12',
            ],
            [
                'name' => 'Preparatory School',
                'name_ar' => 'المرحلة الإعدادية',
                'name_en' => 'Preparatory School',
                'age_min' => 12,
                'age_max' => 15,
                'sort_order' => 3,
                'education_type' => 'k12',
            ],
            [
                'name' => 'Secondary School',
                'name_ar' => 'المرحلة الثانوية',
                'name_en' => 'Secondary School',
                'age_min' => 15,
                'age_max' => 18,
                'sort_order' => 4,
                'education_type' => 'k12',
            ],
        ];

        foreach ($stages as $stage) {
            EducationalStage::create($stage);
        }
    }
} 