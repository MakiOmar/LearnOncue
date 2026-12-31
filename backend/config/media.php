<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Media Library Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options for the media library system
    |
    */

    // Maximum file size in bytes (default: 100MB)
    'max_file_size' => env('MEDIA_MAX_FILE_SIZE', 100 * 1024 * 1024),

    // Allowed file types
    'allowed_types' => [
        'image' => [
            'jpeg', 'jpg', 'png', 'gif', 'webp', 'svg'
        ],
        'video' => [
            'mp4', 'mpeg', 'mpg', 'mov', 'avi', 'webm', 'mkv'
        ],
        'audio' => [
            'mp3', 'wav', 'ogg'
        ],
        'document' => [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'
        ]
    ],

    // Storage disk
    'disk' => env('MEDIA_DISK', 'public'),

    // Storage path
    'path' => env('MEDIA_PATH', 'media'),

    // Generate thumbnails for images
    'generate_thumbnails' => env('MEDIA_GENERATE_THUMBNAILS', true),

    // Thumbnail sizes
    'thumbnail_sizes' => [
        'small' => [150, 150],
        'medium' => [300, 300],
        'large' => [600, 600]
    ],

    // Auto-organize by date
    'organize_by_date' => env('MEDIA_ORGANIZE_BY_DATE', true),

    // Date format for organization
    'date_format' => env('MEDIA_DATE_FORMAT', 'Y/m'),

    // Sanitize filenames
    'sanitize_filenames' => env('MEDIA_SANITIZE_FILENAMES', true),

    // Unique filename handling
    'unique_filenames' => env('MEDIA_UNIQUE_FILENAMES', true),

    /*
    |--------------------------------------------------------------------------
    | Queue image processing
    |--------------------------------------------------------------------------
    |
    | When true, raster image resizing runs on the queue after upload.
    | QUEUE_CONNECTION=sync (tests, or local without a worker) still finishes
    | before the HTTP response. Set false to always process inline.
    | Production database queues need: php artisan queue:work
    |
    */
    'queue_image_processing' => filter_var(env('MEDIA_QUEUE_IMAGE_PROCESSING', true), FILTER_VALIDATE_BOOL),
];
