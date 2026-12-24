<?php

namespace App\Services\Video;

interface GumletClientInterface
{
    public function createUpload(array $payload): array;

    public function signedPlaybackUrl(string $assetId, int $ttlSeconds = 120): string;
}
