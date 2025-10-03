<?php

namespace App\Console\Commands;

use App\Models\Subject;
use App\Models\Content;
use App\Models\UserSubject;
use App\Models\Course;
use App\Models\SubjectGrade;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DeleteDuplicateSubjects extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subjects:delete-duplicates 
                            {--dry-run : Show what would be deleted without actually deleting}
                            {--force : Skip confirmation prompts}
                            {--keep-oldest : Keep the oldest subject instead of the newest}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete subjects with duplicate names, keeping the most recent one by default';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        $force = $this->option('force');
        $keepOldest = $this->option('keep-oldest');

        $this->info('🔍 Searching for duplicate subjects...');

        // Find duplicate subjects grouped by name
        $duplicateGroups = $this->findDuplicateSubjects();

        if (empty($duplicateGroups)) {
            $this->info('✅ No duplicate subjects found.');
            return Command::SUCCESS;
        }

        $this->displayDuplicateSummary($duplicateGroups);

        if ($isDryRun) {
            $this->info('🔍 DRY RUN MODE - No changes will be made');
            $this->displayDetailedDuplicates($duplicateGroups, $keepOldest);
            return Command::SUCCESS;
        }

        // Confirm before proceeding
        if (!$force && !$this->confirm('Do you want to proceed with deleting duplicate subjects?')) {
            $this->info('Operation cancelled.');
            return Command::SUCCESS;
        }

        return $this->deleteDuplicates($duplicateGroups, $keepOldest);
    }

    /**
     * Find duplicate subjects grouped by name
     */
    private function findDuplicateSubjects(): array
    {
        $duplicateNames = Subject::select('name', DB::raw('COUNT(*) as count'))
            ->groupBy('name')
            ->having('count', '>', 1)
            ->orderBy('count', 'desc')
            ->pluck('name')
            ->toArray();

        $duplicateGroups = [];
        foreach ($duplicateNames as $name) {
            $subjects = Subject::where('name', $name)
                ->orderBy('created_at', 'desc')
                ->get();
            $duplicateGroups[] = $subjects;
        }

        return $duplicateGroups;
    }

    /**
     * Display summary of duplicates found
     */
    private function displayDuplicateSummary(array $duplicateGroups): void
    {
        $totalDuplicates = 0;
        $totalToDelete = 0;

        foreach ($duplicateGroups as $group) {
            $totalDuplicates += $group->count();
            $totalToDelete += $group->count() - 1; // Keep one, delete the rest
        }

        $this->info("📊 Found " . count($duplicateGroups) . " groups of duplicate subjects:");
        $this->info("   • Total duplicate subjects: {$totalDuplicates}");
        $this->info("   • Subjects to be deleted: {$totalToDelete}");
        $this->info("   • Subjects to be kept: " . count($duplicateGroups));
        $this->newLine();
    }

    /**
     * Display detailed information about duplicates (for dry run)
     */
    private function displayDetailedDuplicates(array $duplicateGroups, bool $keepOldest): void
    {
        $this->info('📋 Detailed duplicate analysis:');
        $this->newLine();

        foreach ($duplicateGroups as $group) {
            $subjectName = $group->first()->name;
            $this->info("📝 Subject: '{$subjectName}' ({$group->count()} duplicates)");

            // Sort by creation date
            $sortedGroup = $group->sortBy('created_at');
            if (!$keepOldest) {
                $sortedGroup = $group->sortByDesc('created_at');
            }

            foreach ($sortedGroup->values() as $index => $subject) {
                $status = $index === 0 ? '🟢 KEEP' : '🔴 DELETE';
                $this->line("   {$status} ID: {$subject->id} | Created: {$subject->created_at} | Category: {$subject->category}");
            }
            $this->newLine();
        }
    }

    /**
     * Delete duplicate subjects
     */
    private function deleteDuplicates(array $duplicateGroups, bool $keepOldest): int
    {
        $deletedCount = 0;
        $errors = [];

        $this->info('🗑️  Starting deletion process...');
        $progressBar = $this->output->createProgressBar(count($duplicateGroups));
        $progressBar->start();

        DB::beginTransaction();

        try {
            foreach ($duplicateGroups as $group) {
                $subjectName = $group->first()->name;
                
                // Sort subjects by creation date
                $sortedGroup = $group->sortBy('created_at');
                if (!$keepOldest) {
                    $sortedGroup = $group->sortByDesc('created_at');
                }

                // Keep the first one (oldest or newest depending on option), delete the rest
                $subjectsToDelete = $sortedGroup->skip(1);

                foreach ($subjectsToDelete as $subjectToDelete) {
                    $result = $this->deleteSubjectWithRelations($subjectToDelete);
                    
                    if ($result['success']) {
                        $deletedCount++;
                        $this->line("\n✅ Deleted subject ID {$subjectToDelete->id} ('{$subjectName}')");
                        if ($result['related_deleted'] > 0) {
                            $this->line("   📊 Also deleted {$result['related_deleted']} related records");
                        }
                    } else {
                        $errors[] = "Failed to delete subject ID {$subjectToDelete->id}: {$result['error']}";
                        $this->error("\n❌ Failed to delete subject ID {$subjectToDelete->id}: {$result['error']}");
                    }
                }

                $progressBar->advance();
            }

            DB::commit();
            $progressBar->finish();
            $this->newLine(2);

            $this->info("✅ Successfully deleted {$deletedCount} duplicate subjects.");

            if (!empty($errors)) {
                $this->error("⚠️  Some errors occurred:");
                foreach ($errors as $error) {
                    $this->error("   • {$error}");
                }
            }

            return Command::SUCCESS;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("\n❌ Transaction failed: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Delete a subject and handle its relationships
     */
    private function deleteSubjectWithRelations(Subject $subject): array
    {
        try {
            $relatedDeleted = 0;

            // Delete related records
            $relatedDeleted += Content::where('subject_id', $subject->id)->delete();
            $relatedDeleted += UserSubject::where('subject_id', $subject->id)->delete();
            $relatedDeleted += Course::where('subject_id', $subject->id)->delete();
            $relatedDeleted += SubjectGrade::where('subject_id', $subject->id)->delete();

            // Delete the subject itself
            $subject->delete();

            return [
                'success' => true,
                'related_deleted' => $relatedDeleted
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}