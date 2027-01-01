<?php

namespace App\Services\Video;

use Illuminate\Support\Facades\Http;

class GumletClient implements GumletClientInterface
{
    public function createUpload(array $payload): array
    {
        $response = Http::withToken((string) config('services.gumlet.api_key'))
            ->timeout(config('services.http.timeout'))
            ->connectTimeout(config('services.http.connect_timeout'))
            ->post(rtrim((string) config('services.gumlet.api_base'), '/').'/v1/video/assets', $payload);

        $response->throw();

        return $response->json();
    }

    public function signedPlaybackUrl(string $assetId, int $ttlSeconds = 120): string
    {
        $expiresAt = time() + $ttlSeconds;
        $secret = (string) config('services.gumlet.signing_secret');
        $signature = hash_hmac('sha256', $assetId.'|'.$expiresAt, $secret);
        $base = rtrim((string) config('services.gumlet.playback_base'), '/');

        return $base.'/'.$assetId.'?expires='.$expiresAt.'&signature='.$signature;
    }
}
