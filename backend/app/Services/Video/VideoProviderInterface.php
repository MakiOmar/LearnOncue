<?php

namespace App\Services\Video;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Http\UploadedFile;

interface VideoProviderInterface
{
    public function name(): string;

    public function startUpload(User $user, Lesson $lesson, array $payload = []): array;

    public function storeSelfHosted(Lesson $lesson, UploadedFile $file): array;

    public function playback(Lesson $lesson): array;
}
