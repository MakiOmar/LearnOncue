<?php

namespace App\Console\Commands;

use App\Models\SchoolType;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupDuplicateSchoolTypes extends Command
{
    protected $signature = 'school-types:cleanup-duplicates';

    protected $description = 'Clean up duplicate school types from the database';

    public function handle()
    {
        $this->info('Starting cleanup of duplicate school types...');

        $duplicates = DB::table('school_type_translations')
            ->select('locale', 'name', DB::raw('COUNT(*) as count'))
            ->whereNotNull('name')
            ->groupBy('locale', 'name')
            ->having('count', '>', 1)
            ->get();

        if ($duplicates->isEmpty()) {
            $this->info('No duplicate school types found.');
            return 0;
        }

        $this->warn('Found '.$duplicates->count().' duplicate school type(s):');

        foreach ($duplicates as $duplicate) {
            $this->line("- {$duplicate->locale}: {$duplicate->name} (count: {$duplicate->count})");
        }

        if (! $this->confirm('Do you want to proceed with cleanup?')) {
            $this->info('Cleanup cancelled.');
            return 0;
        }

        $deletedCount = 0;

        foreach ($duplicates as $duplicate) {
            $ids = DB::table('school_type_translations')
                ->where('locale', $duplicate->locale)
                ->where('name', $duplicate->name)
                ->orderBy('school_type_id')
                ->pluck('school_type_id');
            $records = SchoolType::whereIn('id', $ids)->orderBy('id')->get();
            $recordsToDelete = $records->skip(1);

            foreach ($recordsToDelete as $record) {
                if ($record->educationalStages()->exists()) {
                    $this->warn("Cannot delete school type '{$duplicate->name}' (ID: {$record->id}) - has associated educational stages");
                    continue;
                }

                $record->delete();
                $deletedCount++;
                $this->line("Deleted duplicate: {$duplicate->name} (ID: {$record->id})");
            }
        }

        $this->info("Cleanup completed! Deleted {$deletedCount} duplicate school type(s).");
        $this->info('Total school types remaining: '.SchoolType::count());

        return 0;
    }
}
