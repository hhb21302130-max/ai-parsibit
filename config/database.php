<?php

declare(strict_types=1);

/** پیکربندی دیتابیس (SQLite برای اجرای سریع/لوکال، MySQL برای هاست اشتراکی) */
return [
    'driver' => getenv('DB_DRIVER') ?: 'sqlite',

    'sqlite' => [
        'path' => getenv('DB_DATABASE') ?: dirname(__DIR__) . '/storage/database.sqlite',
    ],

    'mysql' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'database' => getenv('DB_NAME') ?: 'parsibit_ai',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ],
];
