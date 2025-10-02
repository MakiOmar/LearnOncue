<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\EducationalStage;
use App\Models\Subject;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@learnoncue.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'phone' => '+201234567890',
            'is_active' => true,
        ]);

        // Assign admin to all educational stages and subjects
        $stages = EducationalStage::all();
        $subjects = Subject::all();

        $admin->educationalStages()->attach($stages->pluck('id'));
        $admin->subjects()->attach($subjects->pluck('id'));

        $this->command->info('Admin user created successfully!');
        $this->command->info('Email: admin@learnoncue.com');
        $this->command->info('Password: password');
    }
} 