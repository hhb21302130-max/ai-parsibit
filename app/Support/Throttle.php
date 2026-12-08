<?php

declare(strict_types=1);

namespace App\Support;

/**
 * محدودکننده نرخ ساده و سبک بر پایه فایل (بدون نیاز به Redis/دیتابیس).
 * برای جلوگیری از حملهٔ حدس رمز عبور استفاده می‌شود.
 */
final class Throttle
{
    public static function tooMany(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        $data = self::read($key);
        if ($data === null) {
            return false;
        }
        if ($data['reset'] < time()) {
            self::clear($key);
            return false;
        }
        return $data['count'] >= $maxAttempts;
    }

    public static function hit(string $key, int $decaySeconds): void
    {
        $data = self::read($key);
        if ($data === null || $data['reset'] < time()) {
            $data = ['count' => 0, 'reset' => time() + $decaySeconds];
        }
        $data['count']++;
        self::write($key, $data);
    }

    public static function clear(string $key): void
    {
        $path = self::path($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public static function availableIn(string $key): int
    {
        $data = self::read($key);
        return $data === null ? 0 : max(0, $data['reset'] - time());
    }

    private static function path(string $key): string
    {
        return BASE_PATH . '/storage/cache/throttle-' . hash('sha256', $key) . '.json';
    }

    /** @return array{count:int, reset:int}|null */
    private static function read(string $key): ?array
    {
        $path = self::path($key);
        if (!is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || !isset($data['count'], $data['reset'])) {
            return null;
        }
        return ['count' => (int) $data['count'], 'reset' => (int) $data['reset']];
    }

    /** @param array{count:int, reset:int} $data */
    private static function write(string $key, array $data): void
    {
        $path = self::path($key);
        if (!is_dir(dirname($path))) {
            @mkdir(dirname($path), 0775, true);
        }
        @file_put_contents($path, json_encode($data), LOCK_EX);
    }
}
