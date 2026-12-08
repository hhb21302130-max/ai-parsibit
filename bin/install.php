<?php

declare(strict_types=1);

/**
 * نصب کامل پروژه (دیتابیس + تنظیمات + داده اولیه + مدیر)
 *
 * نمونه:
 *   php bin/install.php --keys --admin=09121234567 --password=Secret12345
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Support\Db;
use App\Support\Installer;
use App\Support\Str;

$options = [];
foreach (array_slice($argv ?? [], 1) as $argument) {
    if (preg_match('/^--([a-z\-]+)=(.*)$/', $argument, $matches) === 1) {
        $options[$matches[1]] = $matches[2];
    } elseif (preg_match('/^--([a-z\-]+)$/', $argument, $matches) === 1) {
        $options[$matches[1]] = true;
    }
}

$withKeys = isset($options['keys']);
$adminMobile = isset($options['admin']) ? Str::normalizeMobile((string) $options['admin']) : '09120000000';
$adminPassword = isset($options['password']) ? (string) $options['password'] : null;
$generated = false;

if ($adminPassword === null || strlen($adminPassword) < 8) {
    $adminPassword = Str::token(9);
    $generated = true;
}

echo '→ درایور دیتابیس: ' . Db::driver() . PHP_EOL;

try {
    $result = Installer::install($withKeys);
    echo '✓ ساختار دیتابیس: ' . $result['statements'] . ' دستور' . PHP_EOL;
    echo '✓ سرویس‌دهنده جدید: ' . $result['providers'] . PHP_EOL;
    echo '✓ مدل جدید: ' . $result['models'] . PHP_EOL;
    echo '✓ دسته جدید: ' . $result['categories'] . PHP_EOL;
    echo '✓ کلید جدید: ' . $result['keys'] . PHP_EOL;

    $created = Installer::ensureAdmin($adminMobile, $adminPassword);
    echo $created
        ? '✓ حساب مدیر ساخته/به‌روزرسانی شد.' . PHP_EOL
        : 'ℹ حساب مدیر از قبل وجود دارد؛ تغییری اعمال نشد.' . PHP_EOL;

    if ($created) {
        echo PHP_EOL . '--- اطلاعات ورود مدیر ---' . PHP_EOL;
        echo 'موبایل: ' . $adminMobile . PHP_EOL;
        if ($generated) {
            echo 'رمز عبور موقت: ' . $adminPassword . PHP_EOL;
            echo '⚠ این رمز را پس از ورود از صفحه پروفایل تغییر دهید.' . PHP_EOL;
        }
    }

    if (!is_file(BASE_PATH . '/storage/keys/app.key')) {
        echo PHP_EOL . 'ℹ کلید رمزنگاری کلیدهای API در اولین استفاده ساخته می‌شود: storage/keys/app.key' . PHP_EOL;
    }
} catch (Throwable $exception) {
    fwrite(STDERR, '✗ خطا: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
