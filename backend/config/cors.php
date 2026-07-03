<?php

declare(strict_types=1);

$defaultOrigins = 'http://localhost:5173,http://localhost:5174,http://localhost:5175';

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Production: set CORS_ALLOWED_ORIGINS to a comma-separated list of SPA
    | origins (e.g. https://admin.example.com,https://store.example.com).
    | Defaults cover local Vite dev servers for admin-merchant, admin-super,
    | and storefront.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', $defaultOrigins)),
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
