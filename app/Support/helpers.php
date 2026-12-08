<?php

declare(strict_types=1);

/**
 * توابع کمکی سراسری (فقط تعداد محدود و ضروری)
 * این فایل در namespace سراسری بارگذاری می‌شود تا در viewها و کلاس‌ها قابل استفاده باشد.
 */

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return \App\Support\Config::get($key, $default);
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return \App\Support\Url::to($path);
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return \App\Support\Url::asset($path);
    }
}

if (!function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return \App\Support\Settings::get($key, $default);
    }
}

if (!function_exists('now_utc')) {
    function now_utc(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}

if (!function_exists('jdate')) {
    /** تبدیل تاریخ UTC دیتابیس به تاریخ شمسی برای نمایش */
    function jdate(?string $utcDateTime, string $format = 'Y/m/d'): string
    {
        return \App\Support\Jalali::formatUtc($utcDateTime, $format);
    }
}

if (!function_exists('jdatetime')) {
    function jdatetime(?string $utcDateTime): string
    {
        return \App\Support\Jalali::formatUtc($utcDateTime, 'Y/m/d H:i');
    }
}

if (!function_exists('fa_digits')) {
    function fa_digits(string|int|float|null $value): string
    {
        return \App\Support\Str::persian((string) ($value ?? ''));
    }
}

if (!function_exists('fa_number')) {
    function fa_number(int|float|null $value): string
    {
        return \App\Support\Str::persianNumber($value);
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return csrf_field_html();
    }
}

if (!function_exists('csrf_field_html')) {
    function csrf_field_html(): string
    {
        return '<input type="hidden" name="_token" value="' . e(\App\Support\Csrf::token()) . '">';
    }
}

if (!function_exists('current_path')) {
    /** مسیر جاری (بدون زیرمسیر نصب و بدون query) */
    function current_path(): string
    {
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        $base = \App\Support\Url::base();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        return \App\Http\Request::normalizePath($path);
    }
}

if (!function_exists('versioned_asset')) {
    /** آدرس asset با نسخه‌بندی برای جلوگیری از کش قدیمی */
    function versioned_asset(string $path): string
    {
        $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
        $version = is_file($file) ? (string) filemtime($file) : '1';
        return asset($path) . '?v=' . $version;
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool
    {
        return \App\Support\Auth::isAdmin();
    }
}
