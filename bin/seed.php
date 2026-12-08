<?php

declare(strict_types=1);

/**
 * درج داده اولیه (سرویس‌دهنده‌ها، مدل‌ها، دسته‌ها و کلیدها)
 *   php bin/seed.php            → بدون کلیدها
 *   php bin/seed.php --keys     → همراه با کلیدهای فایل config/provider-keys.local.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Support\Installer;

$withKeys = in_array('--keys', $argv ?? [], true);

try {
    Installer::seedSettings();
    $result = Installer::seedCatalog($withKeys);
    echo '✓ سرویس‌دهنده جدید: ' . $result['providers'] . PHP_EOL;
    echo '✓ مدل جدید: ' . $result['models'] . PHP_EOL;
    echo '✓ دسته جدید: ' . $result['categories'] . PHP_EOL;
    if ($withKeys) {
        echo '✓ کلید جدید: ' . $result['keys'] . PHP_EOL;
    } else {
        echo 'ℹ کلیدها درج نشدند. برای درج کلیدها از --keys استفاده کنید.' . PHP_EOL;
    }
} catch (Throwable $exception) {
    fwrite(STDERR, '✗ خطا: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
