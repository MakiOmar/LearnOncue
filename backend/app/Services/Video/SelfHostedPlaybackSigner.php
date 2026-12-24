<?php

namespace App\Services\Video;

class SelfHostedPlaybackSigner
{
    public function sign(int $lessonId, string $assetId, int $expiresAt): string
    {
        return hash_hmac('sha256', $lessonId.'|'.$assetId.'|'.$expiresAt, $this->secret());
    }

    public function verify(int $lessonId, string $assetId, int $expiresAt, string $signature): bool
    {
        if ($expiresAt < time()) {
            return false;
        }

        return hash_equals($this->sign($lessonId, $assetId, $expiresAt), $signature);
    }

    public function url(int $lessonId, string $assetId, int $ttlSeconds = 120): string
    {
        $expiresAt = time() + $ttlSeconds;
        $signature = $this->sign($lessonId, $assetId, $expiresAt);

        return url('/api/video/self-hosted/'.$lessonId.'/'.$assetId.'?expires='.$expiresAt.'&signature='.$signature);
    }

    private function secret(): string
    {
        return (string) config('app.key');
    }
}
