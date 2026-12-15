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

/** ورود و ثبت‌نام یکپارچه + خروج */
final class AuthController extends Controller
{
    public function showLogin(Request $request): Response
    {
        $old = Session::get('_old', []);
        $old = is_array($old) ? $old : [];
        // مقدار خام را نگه می‌داریم تا اگر کاربر ۰۹ را جا انداخته، همان ورودی با خطا نمایش داده شود.
        $mobile = trim(Str::toLatinDigits((string) ($old['mobile'] ?? '')));
        $validMobile = preg_match('/^09\d{9}$/', $mobile) === 1
            && preg_match('/^09(\d)\1{8}$/', $mobile) !== 1;
        $exists = $validMobile && UserRepository::exists($mobile);
        $registrationOpen = Settings::bool('registration_open', true);

        $step = (string) ($old['step'] ?? '');
        if ($mobile === '' || !$validMobile) {
            $step = 'mobile';
        } elseif ($step === 'identify') {
            $step = 'mobile';
        } elseif ($step === 'password' && !$exists) {
            $step = 'register';
        } elseif ($step === 'register' && $exists) {
            $step = 'password';
        } elseif (!in_array($step, ['password', 'register'], true)) {
            $step = $exists ? 'password' : 'register';
        }

        if ($step === 'register' && !$registrationOpen) {
            $step = 'mobile';
        }

        return $this->siteView('auth/login', [
            'pageTitle' => 'ورود و ثبت‌نام',
            'next' => $request->string('next'),
            'step' => $step,
            'mobile' => $mobile,
            'exists' => $exists,
            'registrationOpen' => $registrationOpen,
        ]);
    }

    public function login(Request $request): Response
    {
        $next = $this->safeNext($request->string('next'));
        $nextPath = '/login' . ($next !== '' ? '?next=' . urlencode($next) : '');
        $step = $request->string('step');
        $rawMobile = $request->string('mobile');

        [$data, $errors] = $this->validateRequest($request, [
            'mobile' => 'required|mobile',
        ], ['mobile' => 'شماره موبایل']);

        if ($errors !== []) {
            return $this->failedValidation($errors, [
                'mobile' => $rawMobile,
                'step' => 'identify',
            ], $nextPath);
        }

        $mobile = Str::normalizeMobile((string) $data['mobile']);
        $exists = UserRepository::exists($mobile);
        $registrationOpen = Settings::bool('registration_open', true);
        $hasPassword = $request->string('password') !== '';

        // مرحله اول: فقط شماره موبایل وارد شده است.
        if ($step === 'identify' || ($step === '' && !$hasPassword)) {
            if (!$exists && !$registrationOpen) {
                return $this->failedValidation(
                    ['mobile' => 'ثبت‌نام کاربر جدید در حال حاضر غیرفعال است. اگر حساب دارید وارد شوید.'],
                    ['mobile' => $mobile, 'step' => 'identify'],
                    $nextPath
                );
            }

            return $this->siteView('auth/login', [
                'pageTitle' => 'ورود و ثبت‌نام',
                'next' => $next,
                'step' => $exists ? 'password' : 'register',
                'mobile' => $mobile,
                'exists' => $exists,
                'registrationOpen' => $registrationOpen,
            ]);
        }

        // شماره قبلاً ثبت شده است: فقط رمز عبور لازم است.
        if ($exists) {
            [$data, $errors] = $this->validateRequest($request, [
                'password' => 'required',
            ], ['password' => 'رمز عبور']);

            if ($errors !== []) {
                return $this->failedValidation($errors, [
                    'mobile' => $mobile,
                    'step' => 'password',
                ], $nextPath);
            }

            $throttleKey = 'login:' . $request->ip() . ':' . $mobile;
            $maxAttempts = (int) config('app.security.login_max_attempts', 8);
            $lockSeconds = (int) config('app.security.login_lock_seconds', 900);

            if (Throttle::tooMany($throttleKey, $maxAttempts, $lockSeconds)) {
                $minutes = max(1, (int) ceil(Throttle::availableIn($throttleKey) / 60));
                return $this->error(
                    'تعداد تلاش‌های ناموفق زیاد است. لطفاً ' . fa_digits((string) $minutes) . ' دقیقه دیگر تلاش کنید.',
                    '/login'
                );
            }

            $attempt = Auth::attempt($mobile, (string) $data['password']);
            if (!$attempt['ok']) {
                Throttle::hit($throttleKey, $lockSeconds);
                return $this->failedValidation(
                    ['password' => $attempt['message']],
                    ['mobile' => $mobile, 'step' => 'password'],
                    $nextPath
                );
            }

            Throttle::clear($throttleKey);
            Auth::login((array) $attempt['user'], $request->bool('remember'));
            Csrf::rotate();

            return $this->success(
                'خوش آمدید ' . ($attempt['user']['first_name'] ?? '') . '!',
                $next !== '' ? $next : '/panel'
            );
        }

        // شماره جدید: ساخت حساب.
        if (!$registrationOpen) {
            return $this->failedValidation(
                ['mobile' => 'ثبت‌نام کاربر جدید در حال حاضر غیرفعال است. اگر حساب دارید وارد شوید.'],
                ['mobile' => $mobile, 'step' => 'identify'],
                $nextPath
            );
        }

        [$data, $errors] = $this->validateRequest($request, [
            'first_name' => 'required|min:2|max:40',
            'last_name' => 'required|min:2|max:60',
            'password' => 'required|strong_password|confirmed',
        ], [
            'first_name' => 'نام',
            'last_name' => 'نام خانوادگی',
            'password' => 'رمز عبور',
        ]);

        $old = [
            'mobile' => $mobile,
            'step' => 'register',
            'first_name' => $request->string('first_name'),
            'last_name' => $request->string('last_name'),
        ];

        if ($errors !== []) {
            return $this->failedValidation($errors, $old, $nextPath);
        }

        // اگر در همین فاصله شماره ثبت شده باشد، کاربر را به ورود هدایت می‌کنیم.
        if (UserRepository::exists($mobile)) {
            return $this->failedValidation(
                ['mobile' => 'این شماره همین حالا ثبت شده است؛ رمز عبور را وارد کنید.'],
                ['mobile' => $mobile, 'step' => 'password'],
                $nextPath
            );
        }

        $user = UserRepository::create([
            'mobile' => $mobile,
            'first_name' => (string) $data['first_name'],
            'last_name' => (string) $data['last_name'],
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'role' => 'user',
            'plan' => 'free',
            'is_active' => 1,
            'font_weight' => Settings::int('default_font_weight', 500),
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

    public function redirectRegister(Request $request): Response
    {
        $next = $this->safeNext($request->string('next'));
        return $this->redirect('/login' . ($next !== '' ? '?next=' . urlencode($next) : ''));
    }

    public function logout(Request $request): Response
    {
        Auth::logout();
        return $this->success('با موفقیت خارج شدید.', '/');
    }

    /** فقط مسیر داخلی برای بازگشت بعد از ورود مجاز است. */
    private function safeNext(string $next): string
    {
        if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//')) {
            return '';
        }
        return $next;
    }
}
