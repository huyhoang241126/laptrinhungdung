<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Cấu hình IP/CIDR của reverse proxy hoặc tunnel (VD: Nginx, Cloudflare,
    | localhost.run -> "*" hoặc "172.16.0.0/12") để Laravel đọc đúng X-Forwarded-For
    | khi áp dụng rate limit (throttle) theo IP thật của người dùng.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') !== null && trim((string) env('TRUSTED_PROXIES')) !== ''
        ? trim((string) env('TRUSTED_PROXIES'))
        : null,
];
