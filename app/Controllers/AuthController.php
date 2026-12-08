<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\ApiKeyRepository;
use App\Repositories\UserRepository;
use App\Services\QuotaService;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Session;
use App\Support\Settings;
use App\Support\Str;
use App\Support\Throttle;

/** ورود، ثبت‌نام و خروج */
final class AuthController extends Controller
{
    public function showLogin(Request $request): Response
    {
        return $this->siteView('auth/login', [
            'pageTitle' => 'ورود به پنل کاربری',
            'next' => $request->string('next'),
        ]);
    }

    public function login(Request $request): Response
    {
        [$data, $errors] = $this->validateRequest($request, [
            'mobile' => 'required|mobile',
            'password' => 'required|min:6',
        ], ['mobile' => 'شماره موبایل', 'password' => 'رمز عبور']);

        $old = ['mobile' => $request->string('mobile')];
        if ($errors !== []) {
            return $this->failedValidation($errors, $old, '/login');
        }

        $throttleKey = 'login:' . $request->ip() . ':' . Str::normalizeMobile((string) $data['mobile']);
        $maxAttempts = (int) config('app.security.login_max_attempts', 8);
        $lockSeconds = (int) config('app.security.login_lock_seconds', 900);

        if (Throttle::tooMany($throttleKey, $maxAttempts, $lockSeconds)) {
            $minutes = max(1, (int) ceil(Throttle::availableIn($throttleKey) / 60));
            return $this->error(
                'تعداد تلاش‌های ناموفق زیاد است. لطفاً ' . fa_digits((string) $minutes) . ' دقیقه دیگر تلاش کنید.',
                '/login'
            );
        }

        $attempt = Auth::attempt((string) $data['mobile'], (string) $data['password']);
        if (!$attempt['ok']) {
            Throttle::hit($throttleKey, $lockSeconds);
            return $this->failedValidation(
                ['password' => $attempt['message']],
                $old,
                '/login'
            );
        }

        Throttle::clear($throttleKey);
        $remember = $request->bool('remember');
        Auth::login((array) $attempt['user'], $remember);
        Csrf::rotate();

        $next = $request->string('next');
        $target = $next !== '' && str_starts_with($next, '/') ? $next : '/panel';

        return $this->success('خوش آمدید ' . ($attempt['user']['first_name'] ?? '') . '!', $target);
    }

    public function showRegister(Request $request): Response
    {
        if (!Settings::bool('registration_open', true)) {
            return $this->siteView('auth/closed', [
                'pageTitle' => 'ثبت‌نام بسته است',
            ]);
        }

        return $this->siteView('auth/register', [
            'pageTitle' => 'ثبت‌نام در پارسی بیت',
        ]);
    }

    public function register(Request $request): Response
    {
        if (!Settings::bool('registration_open', true)) {
            return $this->error('ثبت‌نام کاربر جدید در حال حاضر غیرفعال است.', '/login');
        }

        [$data, $errors] = $this->validateRequest($request, [
            'first_name' => 'required|min:2|max:40',
            'last_name' => 'required|min:2|max:60',
            'mobile' => 'required|mobile',
            'password' => 'required|min:8|confirmed',
        ], [
            'first_name' => 'نام',
            'last_name' => 'نام خانوادگی',
            'mobile' => 'شماره موبایل',
            'password' => 'رمز عبور',
        ]);

        $old = [
            'first_name' => $request->string('first_name'),
            'last_name' => $request->string('last_name'),
            'mobile' => $request->string('mobile'),
        ];

        if ($errors !== []) {
            return $this->failedValidation($errors, $old, '/register');
        }

        if (UserRepository::exists((string) $data['mobile'])) {
            return $this->failedValidation(['mobile' => 'این شماره موبایل قبلاً ثبت شده است.'], $old, '/register');
        }

        $user = UserRepository::create([
            'mobile' => (string) $data['mobile'],
            'first_name' => (string) $data['first_name'],
            'last_name' => (string) $data['last_name'],
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'role' => 'user',
            'plan' => 'free',
            'is_active' => 1,
            'font_weight' => Settings::int('default_font_weight', 400),
            'chat_daily_limit' => Settings::int('default_chat_daily_limit', 10),
            'api_daily_limit' => Settings::int('default_api_daily_limit', 10),
        ]);

        // ساخت کلید API در همان لحظه ثبت‌نام؛ متن کلید فقط یک بار نمایش داده می‌شود.
        $token = ApiKeyRepository::create((int) $user['id'], 'کلید اصلی');
        Session::put('new_api_token', $token['token']);

        Auth::login($user, true);
        Csrf::rotate();

        return $this->success(
            'حساب کاربری شما ساخته شد. سهمیه امروز: ' . QuotaService::describe($user, QuotaService::KIND_API) . ' درخواست API.',
            '/panel'
        );
    }

    public function logout(Request $request): Response
    {
        Auth::logout();
        return $this->success('با موفقیت خارج شدید.', '/');
    }
}
