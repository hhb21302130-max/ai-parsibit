<?php

declare(strict_types=1);

/**
 * راه‌انداز پروژه (bootstrap)
 * - تعریف مسیر پایه
 * - اتولودر ساده برای namespace اپلیکیشن
 * - بارگذاری .env و فایل‌های config
 * - تنظیم منطقه زمانی و نمایش خطاها
 */

define('BASE_PATH', dirname(__DIR__));
define('APP_START', microtime(true));

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, 4));
    $path = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require_once BASE_PATH . '/app/Support/helpers.php';

App\Support\Env::load(BASE_PATH . '/.env');
App\Support\Config::load(BASE_PATH . '/config');

date_default_timezone_set((string) App\Support\Config::get('app.timezone', 'Asia/Tehran'));
mb_internal_encoding('UTF-8');
setlocale(LC_ALL, 'C');

foreach (['storage', 'storage/cache', 'storage/logs', 'storage/keys'] as $dir) {
    $path = BASE_PATH . '/' . $dir;
    if (!is_dir($path)) {
        @mkdir($path, 0775, true);
    }
}

$debug = (bool) App\Support\Config::get('app.debug', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    if ((bool) App\Support\Config::get('app.security.security_headers', true)) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    }
    if ((bool) App\Support\Config::get('app.security.force_https', false) && (($_SERVER['HTTPS'] ?? '') !== 'on')) {
        // در صورت فعال بودن HTTPS اجباری، درخواست‌های غیرامن به نسخه امن هدایت می‌شوند.
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host !== '' && PHP_SAPI !== 'cli') {
            header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
            exit;
        }
    }
}
