<?php

declare(strict_types=1);

namespace App\Support;

/** تولید آدرس‌ها با پشتیبانی از نصب در زیرمسیر */
final class Url
{
    private static ?string $base = null;

    public static function base(): string
    {
        if (self::$base !== null) {
            return self::$base;
        }
        $configured = (string) Config::get('app.base_path', '');
        if ($configured === '' && PHP_SAPI !== 'cli') {
            $configured = self::detectBasePath();
        }
        self::$base = rtrim($configured, '/');
        return self::$base;
    }

    public static function to(string $path = ''): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }
        $path = '/' . ltrim($path, '/');
        $base = self::base();
        if ($path === '/') {
            return $base === '' ? '/' : $base . '/';
        }
        return $base . $path;
    }

    public static function asset(string $path): string
    {
        return self::to('/assets/' . ltrim($path, '/'));
    }

    public static function absolute(string $path = ''): string
    {
        $configured = (string) Config::get('app.url', '');
        if ($configured === '') {
            return self::to($path);
        }
        return rtrim($configured, '/') . self::to($path);
    }

    /** تشخیص خودکار زیرمسیر از روی مسیر اسکریپت (مثلاً نصب در /ai) */
    private static function detectBasePath(): string
    {
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if ($dir === '' || $dir === '.' || $dir === '/public') {
            return '';
        }
        return $dir === '/' ? '' : $dir;
    }

    public static function currentPath(): string
    {
        return (string) ($_SERVER['REQUEST_URI'] ?? '/');
    }
}
