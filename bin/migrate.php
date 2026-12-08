<?php

declare(strict_types=1);

/** اجرای ساختار دیتابیس: php bin/migrate.php */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Support\Db;
use App\Support\Installer;

try {
    $count = Installer::migrate();
    echo "✓ ساختار دیتابیس ({$count} دستور) روی درایور «" . Db::driver() . "» اجرا شد." . PHP_EOL;
    Installer::seedSettings();
    echo "✓ تنظیمات پیش‌فرض بررسی شد." . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, '✗ خطا: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
