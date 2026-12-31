<?php

namespace App\Services\Video;

class SelfHostedPlaybackSigner
{
    public function sign(int $lessonId, string $assetId, int $expiresAt, int $userId = 0): string
    {
        return hash_hmac('sha256', $lessonId.'|'.$assetId.'|'.$expiresAt.'|'.$userId, $this->secret());
    }

    public function verify(int $lessonId, string $assetId, int $expiresAt, string $signature, int $userId = 0): bool
    {
        if ($expiresAt < time()) {
            return false;
        }

        return hash_equals($this->sign($lessonId, $assetId, $expiresAt, $userId), $signature);
    }

    public function url(int $lessonId, string $assetId, int $ttlSeconds = 120, int $userId = 0): string
    {
        $expiresAt = time() + $ttlSeconds;
        $signature = $this->sign($lessonId, $assetId, $expiresAt, $userId);

        return url('/api/video/self-hosted/'.$lessonId.'/'.$assetId.'?expires='.$expiresAt.'&signature='.$signature.'&uid='.$userId);
    }

    private function secret(): string
    {
        return (string) config('app.key');
    }
}
