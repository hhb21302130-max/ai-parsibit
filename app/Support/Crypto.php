<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * رمزنگاری کلیدهای API سرویس‌دهنده‌ها با AES-256-GCM.
 * کلید رمزنگاری در storage/keys/app.key نگهداری می‌شود و هرگز در گیت قرار نمی‌گیرد.
 */
final class Crypto
{
    private const CIPHER = 'aes-256-gcm';
    private const PREFIX = 'v1:';

    private static ?string $key = null;

    public static function encrypt(string $plainText): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plainText, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new RuntimeException('رمزنگاری کلید ناموفق بود.');
        }
        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(string $payload): ?string
    {
        if (!str_starts_with($payload, self::PREFIX)) {
            return null;
        }
        $raw = base64_decode(substr($payload, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? null : $plain;
    }

    public static function keyPath(): string
    {
        return BASE_PATH . '/storage/keys/app.key';
    }

    private static function key(): string
    {
        if (self::$key !== null) {
            return self::$key;
        }

        $path = self::keyPath();
        if (is_file($path)) {
            $raw = base64_decode(trim((string) file_get_contents($path)), true);
            if ($raw === false || strlen($raw) !== 32) {
                throw new RuntimeException('کلید رمزنگاری نامعتبر است: ' . $path);
            }
            return self::$key = $raw;
        }

        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true)) {
            throw new RuntimeException('ساخت پوشه کلید رمزنگاری ناموفق بود: ' . $dir);
        }
        $raw = random_bytes(32);
        if (@file_put_contents($path, base64_encode($raw)) === false) {
            throw new RuntimeException('نوشتن کلید رمزنگاری ناموفق بود: ' . $path);
        }
        @chmod($path, 0600);

        return self::$key = $raw;
    }
}
