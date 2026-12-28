<?php

return [
    /*
     * Primary database requirement: 'oracle' (Oracle 12c/19c/21c/23ai via OCI8 / Yajra).
     * Local development fallback: 'sqlite'.
     * Optional alternative: 'mysql'.
     */
    'default' => env('DB_CONNECTION', 'sqlite'),

    'connections' => [
        'oracle' => [
            'driver'       => 'oci',
            'host'         => env('ORACLE_HOST', '127.0.0.1'),
            'port'         => env('ORACLE_PORT', '1521'),
            'database'     => env('ORACLE_DATABASE', 'FREEPDB1'),
            'service_name' => env('ORACLE_SERVICE_NAME', 'FREEPDB1'),
            'username'     => env('ORACLE_USERNAME', 'ledgercore'),
            'password'     => env('ORACLE_PASSWORD', ''),
            'charset'      => env('ORACLE_CHARSET', 'AL32UTF8'),
            'prefix'       => '',
        ],

        'sqlite' => [
            'driver'   => 'sqlite',
            'database' => env('DB_DATABASE', 'storage/database/erp.sqlite'),
        ],

        'mysql' => [
            'driver'   => 'mysql',
            'host'     => env('MYSQL_HOST', '127.0.0.1'),
            'port'     => env('MYSQL_PORT', '3306'),
            'database' => env('MYSQL_DATABASE', 'ledgercore_erp'),
            'username' => env('MYSQL_USERNAME', 'root'),
            'password' => env('MYSQL_PASSWORD', ''),
            'charset'  => 'utf8mb4',
        ],
    ],
];
