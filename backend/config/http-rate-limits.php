<?php

return [
    'auth_per_minute' => (int) env('HTTP_RATE_LIMIT_AUTH_PER_MINUTE', 5),
    'auth_email_per_minute' => (int) env('HTTP_RATE_LIMIT_AUTH_EMAIL_PER_MINUTE', 10),
    'api_per_minute' => (int) env('HTTP_RATE_LIMIT_API_PER_MINUTE', 60),
    'public_per_minute' => (int) env('HTTP_RATE_LIMIT_PUBLIC_PER_MINUTE', 60),
    'writes_per_minute' => (int) env('HTTP_RATE_LIMIT_WRITES_PER_MINUTE', 30),
    'uploads_per_minute' => (int) env('HTTP_RATE_LIMIT_UPLOADS_PER_MINUTE', 10),
    'bulk_per_minute' => (int) env('HTTP_RATE_LIMIT_BULK_PER_MINUTE', 10),
    'checkout_per_minute' => (int) env('CHECKOUT_RATE_LIMIT_PER_MINUTE', 10),
    'payment_refresh_per_minute' => (int) env('PAYMENT_REFRESH_RATE_LIMIT_PER_MINUTE', 20),
    'fawry_webhook_per_minute' => (int) env('FAWRY_WEBHOOK_RATE_LIMIT_PER_MINUTE', 120),
    'playback_start_per_minute' => (int) env('PLAYBACK_START_RATE_LIMIT_PER_MINUTE', 30),
];
