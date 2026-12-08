<?php

declare(strict_types=1);

namespace App\Support;

/** ابزارهای رشته‌ای و عددی (پارسی‌سازی، ماسک کلید، توکن تصادفی) */
final class Str
{
    private const PERSIAN_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    private const ARABIC_DIGITS = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    public static function randomHex(int $bytes = 16): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function token(int $bytes = 24): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    public static function persian(?string $value): string
    {
        return str_replace(
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            self::PERSIAN_DIGITS,
            (string) $value
        );
    }

    /** تبدیل اعداد لاتین/عربی داخل رشته به رقم فارسی با جداکننده هزارگان */
    public static function persianNumber(int|float|null $value): string
    {
        if ($value === null) {
            return '—';
        }
        $formatted = is_float($value) && floor($value) != $value
            ? number_format($value, 2, '.', '٬')
            : number_format((float) $value, 0, '.', '٬');
        return self::persian($formatted);
    }

    /** یکسان‌سازی ارقام فارسی/عربی به لاتین (برای ورودی فرم‌ها) */
    public static function toLatinDigits(string $value): string
    {
        return str_replace(
            array_merge(self::PERSIAN_DIGITS, self::ARABIC_DIGITS),
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $value
        );
    }

    public static function normalizeMobile(?string $mobile): string
    {
        $mobile = trim(self::toLatinDigits((string) $mobile));
        $mobile = str_replace([' ', '-', '(', ')', '+'], '', $mobile);
        if (str_starts_with($mobile, '0098')) {
            $mobile = '0' . substr($mobile, 4);
        } elseif (str_starts_with($mobile, '98') && strlen($mobile) === 12) {
            $mobile = '0' . substr($mobile, 2);
        } elseif (str_starts_with($mobile, '9') && strlen($mobile) === 10) {
            $mobile = '0' . $mobile;
        }
        return $mobile;
    }

    public static function maskKey(string $key): string
    {
        $length = strlen($key);
        if ($length <= 10) {
            return substr($key, 0, 3) . '…' . substr($key, -2);
        }
        return substr($key, 0, 6) . '…' . substr($key, -4);
    }

    public static function limit(?string $value, int $length = 120): string
    {
        $value = trim((string) $value);
        if (mb_strlen($value) <= $length) {
            return $value;
        }
        return mb_substr($value, 0, $length) . '…';
    }

    public static function slug(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9\-_]+/', '-', $value) ?? '';
        return trim($value, '-');
    }

    public static function secondsToHuman(int $seconds): string
    {
        if ($seconds < 60) {
            return fa_digits((string) $seconds) . ' ثانیه';
        }
        $minutes = (int) round($seconds / 60);
        if ($minutes < 60) {
            return fa_digits((string) $minutes) . ' دقیقه';
        }
        $hours = (int) round($minutes / 60);
        return fa_digits((string) $hours) . ' ساعت';
    }

    public static function bytes(int $bytes): string
    {
        $units = ['بایت', 'کیلوبایت', 'مگابایت', 'گیگابایت'];
        $index = 0;
        $value = (float) $bytes;
        while ($value >= 1024 && $index < count($units) - 1) {
            $value /= 1024;
            $index++;
        }
        return fa_digits(number_format($value, $index === 0 ? 0 : 1)) . ' ' . $units[$index];
    }
}
