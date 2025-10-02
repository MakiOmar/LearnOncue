<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Run seeders in order of dependencies
        $this->call([
            EducationalStageSeeder::class,
            SchoolTypeSeeder::class,
            SemesterSeeder::class,
            EducationalPathSeeder::class,
            SubjectSeeder::class,
            UserSeeder::class,
        ]);
    }
}
