<?php

namespace Database\Seeders;

use App\Models\Menu;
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

        $schoolTypeIds = \App\Models\SchoolType::pluck('id');
        foreach (\App\Models\EducationalStage::all() as $stage) {
            $stage->schoolTypes()->syncWithoutDetaching($schoolTypeIds);
        }

        if (! Menu::query()->exists()) {
            $this->call(HomepageChromeSeeder::class);
        }
    }
}
