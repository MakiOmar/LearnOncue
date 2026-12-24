<?php

namespace App\Services\Video;

use App\Services\SettingsService;
use InvalidArgumentException;

class VideoProviderResolver
{
    public function __construct(
        private SettingsService $settings,
        private SelfHostedVideoProvider $selfHosted,
        private GumletVideoProvider $gumlet,
    ) {
    }

    public function resolve(string $provider): VideoProviderInterface
    {
        if (! in_array($provider, $this->settings->enabledVideoProviders(), true)) {
            throw new InvalidArgumentException('Video provider is disabled.');
        }

        return match ($provider) {
            'self_hosted' => $this->selfHosted,
            'gumlet' => $this->gumlet,
            default => throw new InvalidArgumentException('Unknown video provider.'),
        };
    }
}
