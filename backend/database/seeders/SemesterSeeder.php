<?php

namespace Database\Seeders;

use App\Models\EducationalStage;
use App\Models\Semester;
use Illuminate\Database\Seeder;

class SemesterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stages = EducationalStage::all();

        foreach ($stages as $stage) {
            switch ($stage->name) {
                case 'Kindergarten':
                    $this->createKindergartenSemesters($stage);
                    break;
                case 'Primary School':
                    $this->createPrimarySemesters($stage);
                    break;
                case 'Preparatory School':
                    $this->createPreparatorySemesters($stage);
                    break;
                case 'Secondary School':
                    $this->createSecondarySemesters($stage);
                    break;
            }
        }
    }

    private function createKindergartenSemesters($stage)
    {
        $semesters = [
            ['name' => 'KG1', 'name_ar' => 'ك ج 1', 'name_en' => 'KG1', 'semester_number' => 1],
            ['name' => 'KG2', 'name_ar' => 'ك ج 2', 'name_en' => 'KG2', 'semester_number' => 2],
        ];

        foreach ($semesters as $semester) {
            Semester::create(array_merge($semester, ['educational_stage_id' => $stage->id]));
        }
    }

    private function createPrimarySemesters($stage)
    {
        $semesters = [
            ['name' => 'Grade 1 - First Semester', 'name_ar' => 'الصف الأول - الفصل الدراسي الأول', 'name_en' => 'Grade 1 - First Semester', 'semester_number' => 1],
            ['name' => 'Grade 1 - Second Semester', 'name_ar' => 'الصف الأول - الفصل الدراسي الثاني', 'name_en' => 'Grade 1 - Second Semester', 'semester_number' => 2],
            ['name' => 'Grade 2 - First Semester', 'name_ar' => 'الصف الثاني - الفصل الدراسي الأول', 'name_en' => 'Grade 2 - First Semester', 'semester_number' => 3],
            ['name' => 'Grade 2 - Second Semester', 'name_ar' => 'الصف الثاني - الفصل الدراسي الثاني', 'name_en' => 'Grade 2 - Second Semester', 'semester_number' => 4],
            ['name' => 'Grade 3 - First Semester', 'name_ar' => 'الصف الثالث - الفصل الدراسي الأول', 'name_en' => 'Grade 3 - First Semester', 'semester_number' => 5],
            ['name' => 'Grade 3 - Second Semester', 'name_ar' => 'الصف الثالث - الفصل الدراسي الثاني', 'name_en' => 'Grade 3 - Second Semester', 'semester_number' => 6],
            ['name' => 'Grade 4 - First Semester', 'name_ar' => 'الصف الرابع - الفصل الدراسي الأول', 'name_en' => 'Grade 4 - First Semester', 'semester_number' => 7],
            ['name' => 'Grade 4 - Second Semester', 'name_ar' => 'الصف الرابع - الفصل الدراسي الثاني', 'name_en' => 'Grade 4 - Second Semester', 'semester_number' => 8],
            ['name' => 'Grade 5 - First Semester', 'name_ar' => 'الصف الخامس - الفصل الدراسي الأول', 'name_en' => 'Grade 5 - First Semester', 'semester_number' => 9],
            ['name' => 'Grade 5 - Second Semester', 'name_ar' => 'الصف الخامس - الفصل الدراسي الثاني', 'name_en' => 'Grade 5 - Second Semester', 'semester_number' => 10],
            ['name' => 'Grade 6 - First Semester', 'name_ar' => 'الصف السادس - الفصل الدراسي الأول', 'name_en' => 'Grade 6 - First Semester', 'semester_number' => 11],
            ['name' => 'Grade 6 - Second Semester', 'name_ar' => 'الصف السادس - الفصل الدراسي الثاني', 'name_en' => 'Grade 6 - Second Semester', 'semester_number' => 12],
        ];

        foreach ($semesters as $semester) {
            Semester::create(array_merge($semester, ['educational_stage_id' => $stage->id]));
        }
    }

    private function createPreparatorySemesters($stage)
    {
        $semesters = [
            ['name' => '1st Prep - First Semester', 'name_ar' => 'أولى إعدادي - الفصل الدراسي الأول', 'name_en' => '1st Prep - First Semester', 'semester_number' => 1],
            ['name' => '1st Prep - Second Semester', 'name_ar' => 'أولى إعدادي - الفصل الدراسي الثاني', 'name_en' => '1st Prep - Second Semester', 'semester_number' => 2],
            ['name' => '2nd Prep - First Semester', 'name_ar' => 'ثانية إعدادي - الفصل الدراسي الأول', 'name_en' => '2nd Prep - First Semester', 'semester_number' => 3],
            ['name' => '2nd Prep - Second Semester', 'name_ar' => 'ثانية إعدادي - الفصل الدراسي الثاني', 'name_en' => '2nd Prep - Second Semester', 'semester_number' => 4],
            ['name' => '3rd Prep - First Semester', 'name_ar' => 'ثالثة إعدادي - الفصل الدراسي الأول', 'name_en' => '3rd Prep - First Semester', 'semester_number' => 5],
            ['name' => '3rd Prep - Second Semester', 'name_ar' => 'ثالثة إعدادي - الفصل الدراسي الثاني', 'name_en' => '3rd Prep - Second Semester', 'semester_number' => 6],
        ];

        foreach ($semesters as $semester) {
            Semester::create(array_merge($semester, ['educational_stage_id' => $stage->id]));
        }
    }

    private function createSecondarySemesters($stage)
    {
        $semesters = [
            ['name' => '1st Secondary - First Semester', 'name_ar' => 'أولى ثانوي - الفصل الدراسي الأول', 'name_en' => '1st Secondary - First Semester', 'semester_number' => 1],
            ['name' => '1st Secondary - Second Semester', 'name_ar' => 'أولى ثانوي - الفصل الدراسي الثاني', 'name_en' => '1st Secondary - Second Semester', 'semester_number' => 2],
            ['name' => '2nd Secondary - Scientific', 'name_ar' => 'ثانية ثانوي - علمي', 'name_en' => '2nd Secondary - Scientific', 'semester_number' => 3],
            ['name' => '2nd Secondary - Literature', 'name_ar' => 'ثانية ثانوي - أدبي', 'name_en' => '2nd Secondary - Literature', 'semester_number' => 4],
            ['name' => '3rd Secondary - Scientific', 'name_ar' => 'ثالثة ثانوي - علمي', 'name_en' => '3rd Secondary - Scientific', 'semester_number' => 5],
            ['name' => '3rd Secondary - Literature', 'name_ar' => 'ثالثة ثانوي - أدبي', 'name_en' => '3rd Secondary - Literature', 'semester_number' => 6],
        ];

        foreach ($semesters as $semester) {
            Semester::create(array_merge($semester, ['educational_stage_id' => $stage->id]));
        }
    }
} 