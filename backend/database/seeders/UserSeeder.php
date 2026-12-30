<?php

namespace Database\Seeders;

use App\Models\EducationalStage;
use App\Models\Level;
use App\Models\School;
use App\Models\SchoolType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a demo school first
        $schoolType = SchoolType::first();
        $demoSchool = School::create([
            'name' => 'Demo School',
            'name_ar' => 'مدرسة تجريبية',
            'name_en' => 'Demo School',
            'address' => 'Cairo, Egypt',
            'phone' => '+201234567890',
            'email' => 'info@demoschool.edu.eg',
            'website' => 'https://demoschool.edu.eg',
            'school_type_id' => $schoolType->id,
            'subscription_plan' => 'premium',
            'max_teachers' => 100,
            'max_students' => 2000,
        ]);

        $primaryStage = EducationalStage::where('name', 'Primary School')->first();
        $primaryLevel = $primaryStage
            ? Level::where('educational_stage_id', $primaryStage->id)->orderBy('level_number')->first()
            : null;
        $academicYear = '2026/2027';

        // Create Platform Admin
        User::create([
            'name' => 'Platform Admin',
            'email' => 'admin@learnoncue.com',
            'password' => Hash::make('password'),
            'role' => 'platform_admin',
            'language_preference' => 'Arabic',
            'phone' => '+201234567891',
            'is_active' => true,
        ]);

        // Create School Admin
        User::create([
            'name' => 'School Admin',
            'email' => 'schooladmin@demoschool.edu.eg',
            'password' => Hash::make('password'),
            'role' => 'school_admin',
            'language_preference' => 'Arabic',
            'school_id' => $demoSchool->id,
            'phone' => '+201234567892',
            'is_active' => true,
        ]);

        // Create Teacher
        User::create([
            'name' => 'Ahmed Teacher',
            'email' => 'teacher@demoschool.edu.eg',
            'password' => Hash::make('password'),
            'role' => 'school_teacher',
            'language_preference' => 'Arabic',
            'school_id' => $demoSchool->id,
            'educational_stage_id' => $primaryStage->id,
            'phone' => '+201234567893',
            'birth_date' => '1985-05-15',
            'is_active' => true,
        ]);

        // Create Student
        User::create([
            'name' => 'Fatima Student',
            'email' => 'student@demoschool.edu.eg',
            'password' => Hash::make('password'),
            'role' => 'school_student',
            'language_preference' => 'Arabic',
            'school_id' => $demoSchool->id,
            'educational_stage_id' => $primaryStage->id,
            'level_id' => $primaryLevel?->id,
            'level_confirmed_year' => $primaryLevel ? $academicYear : null,
            'phone' => '+201234567894',
            'birth_date' => '2012-03-20',
            'is_active' => true,
        ]);

        // Create Parent
        User::create([
            'name' => 'Mohammed Parent',
            'email' => 'parent@example.com',
            'password' => Hash::make('password'),
            'role' => 'parent',
            'language_preference' => 'Arabic',
            'phone' => '+201234567895',
            'birth_date' => '1980-08-10',
            'is_active' => true,
        ]);

        // Create Content Moderator
        User::create([
            'name' => 'Content Moderator',
            'email' => 'moderator@learnoncue.com',
            'password' => Hash::make('password'),
            'role' => 'content_moderator',
            'language_preference' => 'Arabic',
            'phone' => '+201234567896',
            'is_active' => true,
        ]);

        // Create Support Staff
        User::create([
            'name' => 'Support Staff',
            'email' => 'support@learnoncue.com',
            'password' => Hash::make('password'),
            'role' => 'support_staff',
            'language_preference' => 'Arabic',
            'phone' => '+201234567897',
            'is_active' => true,
        ]);
    }
} 