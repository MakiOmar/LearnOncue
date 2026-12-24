<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Jitsi Meet Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Jitsi Meet video conferencing integration.
    | You can use the public Jitsi server (meet.jit.si) or self-host.
    |
    */
    'gumlet' => [
        'api_key' => env('GUMLET_API_KEY'),
        'signing_secret' => env('GUMLET_SIGNING_SECRET'),
        'api_base' => env('GUMLET_API_BASE', 'https://api.gumlet.com'),
        'playback_base' => env('GUMLET_PLAYBACK_BASE', 'https://video.gumlet.io'),
    ],

    'jitsi' => [
        // Jitsi server domain (use meet.jit.si or your own domain)
        'domain' => env('JITSI_DOMAIN', 'meet.jit.si'),
        
        // JWT authentication (optional, for secure meetings)
        'use_jwt' => env('JITSI_USE_JWT', false),
        'app_id' => env('JITSI_APP_ID', ''),
        'api_key' => env('JITSI_API_KEY', ''),
        
        // Default meeting settings
        'default_duration' => env('JITSI_DEFAULT_DURATION', 60), // minutes
        'max_participants' => env('JITSI_MAX_PARTICIPANTS', 100),
        
        // Recording settings (requires Jibri setup)
        'recording_enabled' => env('JITSI_RECORDING_ENABLED', false),
        'recording_storage' => env('JITSI_RECORDING_STORAGE', 'local'),
        
        // Features
        'enable_lobby' => env('JITSI_ENABLE_LOBBY', true),
        'enable_chat' => env('JITSI_ENABLE_CHAT', true),
        'enable_screen_share' => env('JITSI_ENABLE_SCREEN_SHARE', true),
        'enable_whiteboard' => env('JITSI_ENABLE_WHITEBOARD', true),
    ],

];
