<?php

return [
    'auth_per_minute' => (int) env('HTTP_RATE_LIMIT_AUTH_PER_MINUTE', 5),
    'api_per_minute' => (int) env('HTTP_RATE_LIMIT_API_PER_MINUTE', 60),
    'public_per_minute' => (int) env('HTTP_RATE_LIMIT_PUBLIC_PER_MINUTE', 60),
];
