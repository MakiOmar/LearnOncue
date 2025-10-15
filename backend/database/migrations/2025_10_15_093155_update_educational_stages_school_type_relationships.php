<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Assign existing educational stages to National Schools (ID: 2)
        // This ensures the cascading selection works immediately
        
        DB::table('educational_stages')->whereNull('school_type_id')->update(['school_type_id' => 2]);
        
        // Create additional stages for International Schools (ID: 1) and Official Language Schools (ID: 3)
        // This allows each school type to have its own set of educational stages
        
        $internationalStages = [
            [
                'name' => 'Kindergarten',
                'name_ar' => 'رياض الأطفال',
                'name_en' => 'Kindergarten',
                'age_min' => 3,
                'age_max' => 5,
                'sort_order' => 1,
                'education_type' => 'k12',
                'school_type_id' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Primary School',
                'name_ar' => 'المرحلة الابتدائية',
                'name_en' => 'Primary School',
                'age_min' => 6,
                'age_max' => 12,
                'sort_order' => 2,
                'education_type' => 'k12',
                'school_type_id' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Preparatory School',
                'name_ar' => 'المرحلة الإعدادية',
                'name_en' => 'Preparatory School',
                'age_min' => 12,
                'age_max' => 15,
                'sort_order' => 3,
                'education_type' => 'k12',
                'school_type_id' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Secondary School',
                'name_ar' => 'المرحلة الثانوية',
                'name_en' => 'Secondary School',
                'age_min' => 15,
                'age_max' => 18,
                'sort_order' => 4,
                'education_type' => 'k12',
                'school_type_id' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];
        
        $officialLanguageStages = [
            [
                'name' => 'Kindergarten',
                'name_ar' => 'رياض الأطفال',
                'name_en' => 'Kindergarten',
                'age_min' => 3,
                'age_max' => 5,
                'sort_order' => 1,
                'education_type' => 'k12',
                'school_type_id' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Primary School',
                'name_ar' => 'المرحلة الابتدائية',
                'name_en' => 'Primary School',
                'age_min' => 6,
                'age_max' => 12,
                'sort_order' => 2,
                'education_type' => 'k12',
                'school_type_id' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Preparatory School',
                'name_ar' => 'المرحلة الإعدادية',
                'name_en' => 'Preparatory School',
                'age_min' => 12,
                'age_max' => 15,
                'sort_order' => 3,
                'education_type' => 'k12',
                'school_type_id' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Secondary School',
                'name_ar' => 'المرحلة الثانوية',
                'name_en' => 'Secondary School',
                'age_min' => 15,
                'age_max' => 18,
                'sort_order' => 4,
                'education_type' => 'k12',
                'school_type_id' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];
        
        // Insert new stages for International and Official Language schools
        DB::table('educational_stages')->insert($internationalStages);
        DB::table('educational_stages')->insert($officialLanguageStages);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Set all school_type_id to null
        DB::table('educational_stages')->update(['school_type_id' => null]);
    }
};
