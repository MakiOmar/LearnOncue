<?php

return [
    // Comma-separated IPs, or * when every request already passed a trusted reverse proxy.
    'at' => (string) env('TRUSTED_PROXIES', ''),
];
