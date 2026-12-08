<?php

declare(strict_types=1);

namespace App\Support;

use App\Repositories\RememberRepository;
use App\Repositories\UserRepository;

/** احراز هویت مبتنی بر نشست + کوکی «ورود کش‌شده» */
final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $user = null;
    private static bool $resolved = false;

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }
        self::$resolved = true;

        $userId = Session::get('user_id');
        if ($userId !== null) {
            $user = UserRepository::find((int) $userId);
            if ($user !== null && (int) $user['is_active'] === 1) {
                self::$user = $user;
                return self::$user;
            }
            self::logout();
            return null;
        }

        // تلاش برای ورود با کوکی امن (cached login)
        $remembered = RememberRepository::consumeCookie();
        if ($remembered !== null) {
            $user = UserRepository::find((int) $remembered['user_id']);
            if ($user !== null && (int) $user['is_active'] === 1) {
                self::login($user, false);
                return self::$user;
            }
        }

        return null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? 'user') === 'admin';
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user === null ? null : (int) $user['id'];
    }

    /** @param array<string, mixed> $user */
    public static function login(array $user, bool $remember = false): void
    {
        Session::regenerate();
        Session::put('user_id', (int) $user['id']);
        Session::put('auth_time', time());
        UserRepository::touchLogin((int) $user['id']);

        self::$user = $user;
        self::$resolved = true;

        if ($remember) {
            RememberRepository::issue((int) $user['id']);
        }
    }

    public static function logout(): void
    {
        $userId = Session::get('user_id');
        if ($userId !== null) {
            RememberRepository::forgetForUser((int) $userId);
        }
        RememberRepository::clearCookie();
        Session::destroy();
        self::$user = null;
        self::$resolved = true;
    }

    /**
     * تلاش برای ورود با موبایل و رمز عبور
     *
     * @return array{ok:bool, user?:array<string,mixed>, message:string}
     */
    public static function attempt(string $mobile, string $password): array
    {
        $mobile = Str::normalizeMobile($mobile);
        $user = UserRepository::findByMobile($mobile);
        if ($user === null) {
            return ['ok' => false, 'message' => 'شماره موبایل یا رمز عبور اشتباه است.'];
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'message' => 'شماره موبایل یا رمز عبور اشتباه است.'];
        }
        if ((int) $user['is_active'] !== 1) {
            return ['ok' => false, 'message' => 'حساب کاربری شما غیرفعال شده است. با پشتیبانی تماس بگیرید.'];
        }

        return ['ok' => true, 'user' => $user, 'message' => ''];
    }

    /** برای تست‌ها: پاک کردن حافظه کاربر جاری */
    public static function resetCache(): void
    {
        self::$user = null;
        self::$resolved = false;
    }
}
