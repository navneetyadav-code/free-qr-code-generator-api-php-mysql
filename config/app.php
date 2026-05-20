<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'QR Control Center'),
    'env' => env('APP_ENV', 'production'),
    'debug' => filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOL),
    'url' => rtrim((string) env('APP_URL', ''), '/'),
    'timezone' => env('APP_TIMEZONE', 'UTC'),
    'locale' => env('APP_LOCALE', 'en'),
    'key' => env('APP_KEY', ''),
    'session' => [
        'name' => env('SESSION_NAME', 'qrsaas_session'),
        'lifetime' => (int) env('SESSION_LIFETIME', 120),
        'secure' => filter_var(env('SESSION_SECURE', false), FILTER_VALIDATE_BOOL),
        'path' => storage_path('sessions'),
    ],
    'mail' => [
        'enabled' => filter_var(env('MAIL_ENABLED', false), FILTER_VALIDATE_BOOL),
        'host' => env('MAIL_HOST', ''),
        'port' => (int) env('MAIL_PORT', 587),
        'username' => env('MAIL_USERNAME', ''),
        'password' => env('MAIL_PASSWORD', ''),
        'encryption' => env('MAIL_ENCRYPTION', 'tls'),
        'from_address' => env('MAIL_FROM_ADDRESS', 'no-reply@example.com'),
        'from_name' => env('MAIL_FROM_NAME', 'QR Control Center'),
    ],
    'redirect_status' => (int) env('DEFAULT_REDIRECT_STATUS', 302),
    'scan_rate_limit' => (int) env('SCAN_RATE_LIMIT', 60),
    'scan_rate_window' => (int) env('SCAN_RATE_WINDOW', 60),
    'enable_geo_lookup' => filter_var(env('ENABLE_GEO_LOOKUP', false), FILTER_VALIDATE_BOOL),
    'admin_email' => env('ADMIN_EMAIL', 'admin@example.com'),
];
