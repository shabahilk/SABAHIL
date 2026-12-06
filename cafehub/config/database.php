<?php

declare(strict_types=1);

return [
    // Set 'driver' => 'mysql' to use XAMPP MySQL, or 'sqlite' for zero-config portable execution.
    'driver' => getenv('CAFEHUB_DB_DRIVER') ?: 'sqlite',

    'sqlite' => [
        'path' => dirname(__DIR__) . '/database/cafehub.sqlite',
    ],

    'mysql' => [
        'host' => getenv('CAFEHUB_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('CAFEHUB_DB_PORT') ?: '3306',
        'database' => getenv('CAFEHUB_DB_NAME') ?: 'cafehub',
        'username' => getenv('CAFEHUB_DB_USER') ?: 'root',
        'password' => getenv('CAFEHUB_DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
];
