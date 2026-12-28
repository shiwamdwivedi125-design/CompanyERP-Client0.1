<?php

return [
    'mailer'       => env('MAIL_MAILER', 'log'),
    'host'         => env('MAIL_HOST', ''),
    'port'         => (int) env('MAIL_PORT', 587),
    'username'     => env('MAIL_USERNAME', ''),
    'password'     => env('MAIL_PASSWORD', ''),
    'encryption'   => env('MAIL_ENCRYPTION', 'tls'),
    'from_address' => env('MAIL_FROM_ADDRESS', 'accounts@ledgercore.local'),
    'from_name'    => env('MAIL_FROM_NAME', 'LedgerCore ERP'),
];
