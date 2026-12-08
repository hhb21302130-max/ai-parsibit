<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Config;
use App\Support\Db;
use App\Support\Str;

/** «ورود کش‌شده» با کوکی امن (selector:validator) و توکن هش‌شده در دیتابیس */
final class RememberRepository
{
    public static function issue(int $userId): void
    {
        $selector = Str::randomHex(9);
        $validator = Str::randomHex(32);
        $lifetime = (int) Config::get('app.session.remember_lifetime', 2592000);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + $lifetime);

        Db::insert('remember_tokens', [
            'user_id' => $userId,
            'selector' => $selector,
            'validator_hash' => hash('sha256', $validator),
            'expires_at' => $expiresAt,
            'created_at' => now_utc(),
        ]);

        self::setCookie($selector . ':' . $validator, time() + $lifetime);
    }

    /**
     * اعتبارسنجی کوکی و چرخش توکن (کاهش خطر سرقت)
     *
     * @return array<string, mixed>|null
     */
    public static function consumeCookie(): ?array
    {
        $cookie = $_COOKIE[self::cookieName()] ?? null;
        if (!is_string($cookie) || !str_contains($cookie, ':')) {
            return null;
        }
        [$selector, $validator] = explode(':', $cookie, 2);
        if ($selector === '' || $validator === '') {
            return null;
        }

        $row = Db::first('SELECT * FROM `remember_tokens` WHERE `selector` = ?', [$selector]);
        if ($row === null) {
            return null;
        }
        if (strtotime((string) $row['expires_at']) < time()) {
            Db::delete('remember_tokens', '`selector` = ?', [$selector]);
            self::clearCookie();
            return null;
        }
        if (!hash_equals((string) $row['validator_hash'], hash('sha256', $validator))) {
            // نشانهٔ تلاش برای جعل کوکی: تمام توکن‌های این کاربر باطل می‌شود.
            Db::delete('remember_tokens', '`user_id` = ?', [(int) $row['user_id']]);
            self::clearCookie();
            return null;
        }

        Db::delete('remember_tokens', '`id` = ?', [(int) $row['id']]);
        self::issue((int) $row['user_id']);

        return $row;
    }

    public static function forgetForUser(int $userId): void
    {
        Db::delete('remember_tokens', '`user_id` = ?', [$userId]);
    }

    public static function prune(): void
    {
        Db::delete('remember_tokens', '`expires_at` < ?', [now_utc()]);
    }

    public static function clearCookie(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        $_COOKIE[self::cookieName()] = '';
        setcookie(self::cookieName(), '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function setCookie(string $value, int $expires): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        setcookie(self::cookieName(), $value, [
            'expires' => $expires,
            'path' => '/',
            'httponly' => true,
            'secure' => $https,
            'samesite' => 'Lax',
        ]);
    }

    private static function cookieName(): string
    {
        return (string) Config::get('app.session.remember_cookie', 'pb_remember');
    }
}
