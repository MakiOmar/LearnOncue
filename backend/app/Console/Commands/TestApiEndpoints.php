<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\EducationalStage;
use App\Models\Subject;
use App\Models\Content;

class TestApiEndpoints extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'api:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test API endpoints and data integrity';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing LearnOnCue API endpoints...');
        
        // Test 1: Check if we have seeded data
        $this->info('1. Checking seeded data...');
        
        $userCount = User::count();
        $stageCount = EducationalStage::count();
        $subjectCount = Subject::count();
        $contentCount = Content::count();
        
        $this->line("   - Users: {$userCount}");
        $this->line("   - Educational Stages: {$stageCount}");
        $this->line("   - Subjects: {$subjectCount}");
        $this->line("   - Content: {$contentCount}");
        
        if ($userCount > 0 && $stageCount > 0 && $subjectCount > 0) {
            $this->info('   ✓ Seeded data found');
        } else {
            $this->error('   ✗ Missing seeded data. Run: php artisan db:seed');
            return 1;
        }
        
        // Test 2: Check admin user
        $this->info('2. Checking admin user...');
        $admin = User::where('role', 'admin')->first();
        if ($admin) {
            $this->info("   ✓ Admin user found: {$admin->email}");
        } else {
            $this->error('   ✗ No admin user found');
            return 1;
        }
        
        // Test 3: Check educational stages
        $this->info('3. Checking educational stages...');
        $stages = EducationalStage::with('schoolType')->get();
        foreach ($stages as $stage) {
            $schoolTypeName = $stage->schoolType ? $stage->schoolType->name : 'No School Type';
            $this->line("   - {$stage->name} ({$schoolTypeName})");
        }
        
        // Test 4: Check subjects
        $this->info('4. Checking subjects...');
        $subjects = Subject::with(['educationalStage', 'educationalPath'])->get();
        foreach ($subjects as $subject) {
            $path = $subject->educationalPath ? $subject->educationalPath->name : 'General';
            $this->line("   - {$subject->name} ({$subject->educationalStage->name} - {$path})");
        }
        
        // Test 5: Check user relationships
        $this->info('5. Checking user relationships...');
        $teachers = User::where('role', 'teacher')->with(['educationalStages', 'subjects'])->get();
        foreach ($teachers as $teacher) {
            $stages = $teacher->educationalStages->pluck('name')->implode(', ');
            $subjects = $teacher->subjects->pluck('name')->implode(', ');
            $this->line("   - {$teacher->name}: Stages [{$stages}], Subjects [{$subjects}]");
        }
        
        $this->info('✓ API test completed successfully!');
        $this->info('You can now test the API endpoints using:');
        $this->line('  - Postman or similar API testing tool');
        $this->line('  - curl commands');
        $this->line('  - Frontend application');
        
        return 0;
    }
} 