<?php

return [
    'auth_per_minute' => (int) env('HTTP_RATE_LIMIT_AUTH_PER_MINUTE', 5),
    'api_per_minute' => (int) env('HTTP_RATE_LIMIT_API_PER_MINUTE', 60),
    'public_per_minute' => (int) env('HTTP_RATE_LIMIT_PUBLIC_PER_MINUTE', 60),
    'writes_per_minute' => (int) env('HTTP_RATE_LIMIT_WRITES_PER_MINUTE', 30),
    'uploads_per_minute' => (int) env('HTTP_RATE_LIMIT_UPLOADS_PER_MINUTE', 10),
    'bulk_per_minute' => (int) env('HTTP_RATE_LIMIT_BULK_PER_MINUTE', 10),
];
