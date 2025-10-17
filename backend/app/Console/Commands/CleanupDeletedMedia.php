<?php

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupDeletedMedia extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'media:cleanup-deleted {--force : Permanently delete files}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up soft-deleted media files and permanently remove them';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $force = $this->option('force');

        // Get all soft-deleted media
        $deletedMedia = Media::onlyTrashed()->get();

        if ($deletedMedia->isEmpty()) {
            $this->info('No soft-deleted media found.');
            return 0;
        }

        $this->info("Found {$deletedMedia->count()} soft-deleted media items.");

        if (!$force) {
            $this->warn('Run with --force flag to permanently delete files.');
            $this->table(
                ['ID', 'Title', 'File Path', 'Deleted At'],
                $deletedMedia->map(function ($media) {
                    return [
                        $media->id,
                        $media->title,
                        $media->file_path,
                        $media->deleted_at->format('Y-m-d H:i:s')
                    ];
                })
            );
            return 0;
        }

        $deletedCount = 0;

        foreach ($deletedMedia as $media) {
            // Delete all file sizes
            if ($media->sizes) {
                foreach ($media->sizes as $size => $path) {
                    if (Storage::disk($media->disk)->exists($path)) {
                        Storage::disk($media->disk)->delete($path);
                        $this->line("Deleted size '{$size}': {$path}");
                    }
                }
            }

            // Delete main file
            if (Storage::disk($media->disk)->exists($media->file_path)) {
                Storage::disk($media->disk)->delete($media->file_path);
                $this->line("Deleted main file: {$media->file_path}");
            }

            // Delete thumbnail
            if ($media->thumbnail_path && Storage::disk($media->disk)->exists($media->thumbnail_path)) {
                Storage::disk($media->disk)->delete($media->thumbnail_path);
                $this->line("Deleted thumbnail: {$media->thumbnail_path}");
            }

            // Permanently delete from database
            $media->forceDelete();
            $deletedCount++;

            $this->info("✓ Permanently deleted media #{$media->id}: {$media->title}");
        }

        $this->info("\nSuccessfully deleted {$deletedCount} media items and their files.");
        return 0;
    }
}
