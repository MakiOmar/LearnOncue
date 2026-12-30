<?php

return [
    'api_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 120),
    'checkout_per_minute' => (int) env('CHECKOUT_RATE_LIMIT_PER_MINUTE', 10),
    'payment_refresh_per_minute' => (int) env('PAYMENT_REFRESH_RATE_LIMIT_PER_MINUTE', 20),
    'fawry_webhook_per_minute' => (int) env('FAWRY_WEBHOOK_RATE_LIMIT_PER_MINUTE', 120),
    'login_per_minute' => (int) env('LOGIN_RATE_LIMIT_PER_MINUTE', 10),
    'playback_start_per_minute' => (int) env('PLAYBACK_START_RATE_LIMIT_PER_MINUTE', 30),
];
