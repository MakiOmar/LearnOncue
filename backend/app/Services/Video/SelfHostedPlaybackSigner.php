<?php

namespace App\Services\Video;

class SelfHostedPlaybackSigner
{
    public const TTL_SECONDS = 21600;

    public function sign(int $lessonId, string $assetId, int $expiresAt, int $userId = 0, string $sessionId = ''): string
    {
        return hash_hmac('sha256', $lessonId.'|'.$assetId.'|'.$expiresAt.'|'.$userId.'|'.$sessionId, $this->secret());
    }

    public function verify(int $lessonId, string $assetId, int $expiresAt, string $signature, int $userId = 0, string $sessionId = ''): bool
    {
        if ($expiresAt < time()) {
            return false;
        }

        return hash_equals($this->sign($lessonId, $assetId, $expiresAt, $userId, $sessionId), $signature);
    }

    public function url(int $lessonId, string $assetId, int $ttlSeconds = self::TTL_SECONDS, int $userId = 0, string $sessionId = ''): string
    {
        $expiresAt = time() + $ttlSeconds;
        $signature = $this->sign($lessonId, $assetId, $expiresAt, $userId, $sessionId);
        $query = 'expires='.$expiresAt.'&signature='.$signature.'&uid='.$userId;
        if ($sessionId !== '') {
            $query .= '&sid='.rawurlencode($sessionId);
        }

        return url('/api/video/self-hosted/'.$lessonId.'/'.$assetId.'?'.$query);
    }

    private function secret(): string
    {
        return (string) config('app.key');
    }
}
