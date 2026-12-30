<?php

namespace Database\Seeders;

use App\Models\EducationalStage;
use App\Models\Level;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $primaryStage = EducationalStage::where('name', 'Primary School')->first();
        $primaryLevel = $primaryStage
            ? Level::where('educational_stage_id', $primaryStage->id)->orderBy('level_number')->first()
            : null;
        $academicYear = '2026/2027';

        User::create([
            'name' => 'Platform Admin',
            'email' => 'admin@learnoncue.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'language_preference' => 'Arabic',
            'phone' => '+201234567891',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        User::create([
            'name' => 'Ahmed Teacher',
            'email' => 'teacher@learnoncue.com',
            'password' => Hash::make('password'),
            'role' => 'teacher',
            'approval_status' => 'approved',
            'language_preference' => 'Arabic',
            'educational_stage_id' => $primaryStage?->id,
            'phone' => '+201234567893',
            'birth_date' => '1985-05-15',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Fatima Student',
            'email' => 'student@learnoncue.com',
            'password' => Hash::make('password'),
            'role' => 'student',
            'approval_status' => 'approved',
            'language_preference' => 'Arabic',
            'educational_stage_id' => $primaryStage?->id,
            'level_id' => $primaryLevel?->id,
            'level_confirmed_year' => $primaryLevel ? $academicYear : null,
            'phone' => '+201234567894',
            'birth_date' => '2012-03-20',
            'is_active' => true,
        ]);
    }
}
