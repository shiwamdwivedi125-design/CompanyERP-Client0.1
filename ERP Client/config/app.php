<?php

return [
    'name' => env('APP_NAME', 'LedgerCore ERP'),
    'env' => env('APP_ENV', 'local'),
    'debug' => filter_var(env('APP_DEBUG', true), FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim((string) env('APP_URL', 'http://localhost:8000'), '/'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Kolkata'),
    'key' => env('APP_KEY', 'base64:TGVkZ2VyQ29yZUVSUDIwMjZTZWNyZXRLZXlDaGFuZ2VNZSE='),
    'session_lifetime' => (int) env('SESSION_LIFETIME', 120),
    'upload_max_mb' => (int) env('UPLOAD_MAX_MB', 10),
    'demo_mode' => filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),
];
