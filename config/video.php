<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Video Service Driver
    |--------------------------------------------------------------------------
    |
    | Supported drivers: "mux", "local", "bunny"
    | If the default driver (e.g. mux) is not configured or fails,
    | the upload fails and notifies the user without falling back to local storage.
    |
    */
    'default' => env('VIDEO_DRIVER', 'mux'),

    /*
    |--------------------------------------------------------------------------
    | Video Service Drivers Configuration
    |--------------------------------------------------------------------------
    */
    'drivers' => [

        'mux' => [
            'token_id' => env('MUX_TOKEN_ID'),
            'token_secret' => env('MUX_TOKEN_SECRET'),
            'signing_key_id' => env('MUX_SIGNING_KEY_ID'),
            'signing_key_private' => env('MUX_SIGNING_KEY_PRIVATE'),
            'webhook_secret' => env('MUX_WEBHOOK_SECRET'),
            'base_url' => env('MUX_BASE_URL', 'https://api.mux.com/video/v1'),
            'playback_policy' => explode(',', (string) env('MUX_PLAYBACK_POLICY', 'signed')),
            'token_lifetime' => (int) env('MUX_TOKEN_LIFETIME', 3600),
            'cors_origin' => env('MUX_CORS_ORIGIN', '*'),
            'timeout' => (int) env('MUX_TIMEOUT', 3600),
        ],

        'local' => [
            'disk' => env('VIDEO_LOCAL_DISK', 'public'),
            'path' => 'videos/lessons',
        ],

        'bunny' => [
            'api_key' => env('BUNNY_API_KEY'),
            'library_id' => env('BUNNY_LIBRARY_ID'),
            'pull_zone' => env('BUNNY_PULL_ZONE'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Chunked Upload Settings
    |--------------------------------------------------------------------------
    */
    'chunking' => [
        'chunk_size' => 10 * 1024 * 1024, // 10MB
        'temp_disk' => 'local',
        'temp_path' => 'chunks',
        'max_file_size' => 4 * 1024 * 1024 * 1024, // 4GB
    ],

];
