<?php

use App\Http\Middleware\SetValidationLocale;

if (! function_exists('api_message')) {
    function api_message(string $key, array $replace = []): string
    {
        return SetValidationLocale::message($key, $replace);
    }
}
