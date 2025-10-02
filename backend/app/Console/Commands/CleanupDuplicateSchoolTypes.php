<?php

namespace App\Console\Commands;

use App\Models\SchoolType;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupDuplicateSchoolTypes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'school-types:cleanup-duplicates';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up duplicate school types from the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting cleanup of duplicate school types...');

        // Find duplicates based on name_en
        $duplicates = DB::table('school_types')
            ->select('name_en', DB::raw('COUNT(*) as count'))
            ->whereNotNull('name_en')
            ->groupBy('name_en')
            ->having('count', '>', 1)
            ->get();

        if ($duplicates->isEmpty()) {
            $this->info('No duplicate school types found.');
            return 0;
        }

        $this->warn("Found " . $duplicates->count() . " duplicate school type(s):");

        foreach ($duplicates as $duplicate) {
            $this->line("- {$duplicate->name_en} (count: {$duplicate->count})");
        }

        if (!$this->confirm('Do you want to proceed with cleanup?')) {
            $this->info('Cleanup cancelled.');
            return 0;
        }

        $deletedCount = 0;

        foreach ($duplicates as $duplicate) {
            // Get all records with this name_en
            $records = SchoolType::where('name_en', $duplicate->name_en)->orderBy('id')->get();
            
            // Keep the first one, delete the rest
            $firstRecord = $records->first();
            $recordsToDelete = $records->skip(1);

            foreach ($recordsToDelete as $record) {
                // Check if this record has any relationships
                if ($record->educationalStages()->exists()) {
                    $this->warn("Cannot delete school type '{$record->name_en}' (ID: {$record->id}) - has associated educational stages");
                    continue;
                }

                if ($record->schools()->exists()) {
                    $this->warn("Cannot delete school type '{$record->name_en}' (ID: {$record->id}) - has associated schools");
                    continue;
                }

                $record->delete();
                $deletedCount++;
                $this->line("Deleted duplicate: {$record->name_en} (ID: {$record->id})");
            }
        }

        $this->info("Cleanup completed! Deleted {$deletedCount} duplicate school type(s).");

        // Show final count
        $finalCount = SchoolType::count();
        $this->info("Total school types remaining: {$finalCount}");

        return 0;
    }
} 