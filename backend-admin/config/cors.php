<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Mặc định cho phép "*" để Expo Web / trình duyệt cục bộ kết nối không bị lỗi CORS.
    | Khi triển khai thật chỉ cho Web cụ thể, đặt CORS_ALLOWED_ORIGINS trong .env.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', '*'))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => ['X-Idempotency-Replayed'],

    'max_age' => 0,

    'supports_credentials' => false,
];
