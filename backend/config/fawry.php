<?php

return [
    'merchant_code' => env('FAWRY_MERCHANT_CODE'),
    'security_key' => env('FAWRY_SECURITY_KEY'),
    'staging' => filter_var(env('FAWRY_STAGING', true), FILTER_VALIDATE_BOOLEAN),
    'callback_url' => env('FAWRY_CALLBACK_URL'),
    'staging_host' => 'https://atfawry.fawrystaging.com',
    'production_host' => 'https://www.atfawry.com',
    'code_ttl_hours' => 48,
    'status_throttle_seconds' => 15,
];
