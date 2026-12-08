<?php

declare(strict_types=1);

namespace App\Support;

use App\Http\Request;

/** توکن CSRF برای فرم‌ها و درخواست‌های AJAX */
final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(24));
            Session::put(self::KEY, $token);
        }
        return $token;
    }

    public static function verify(?string $token): bool
    {
        $known = Session::get(self::KEY);
        return is_string($known) && is_string($token) && $token !== '' && hash_equals($known, $token);
    }

    public static function verifyRequest(Request $request): bool
    {
        $token = $request->input('_token') ?? $request->header('X-CSRF-Token');
        return self::verify(is_string($token) ? $token : null);
    }

    public static function rotate(): void
    {
        Session::forget(self::KEY);
        self::token();
    }
}
