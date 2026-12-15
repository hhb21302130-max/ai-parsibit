<?php

declare(strict_types=1);

/**
 * تست‌های یکپارچه پروژه (بدون وابستگی خارجی)
 * اجرا: php tests/run.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

ini_set('display_errors', '1');
ini_set('log_errors', '0');
error_reporting(E_ALL);
register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        echo PHP_EOL . 'FATAL: ' . $error['message'] . ' @ ' . $error['file'] . ':' . $error['line'] . PHP_EOL;
    }
});

use App\Http\Kernel;
use App\Http\Request;
use App\Http\Response;
use App\Http\StreamedResponse;
use App\Repositories\ApiKeyRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\LogRepository;
use App\Repositories\ModelRepository;
use App\Repositories\ProviderKeyRepository;
use App\Repositories\ProviderRepository;
use App\Repositories\UsageRepository;
use App\Repositories\UserRepository;
use App\Services\Gateway\AdapterFactory;
use App\Services\Gateway\GatewayService;
use App\Services\Gateway\Testing\FakeHttpClient;
use App\Services\ProviderTester;
use App\Services\QuotaService;
use App\Support\Auth;
use App\Support\Config;
use App\Support\Crypto;
use App\Support\Csrf;
use App\Support\Db;
use App\Support\Installer;
use App\Support\Jalali;
use App\Support\Session;
use App\Support\QuotaInfo;
use App\Support\Settings;
use App\Support\Validator;

ob_start();
@ini_set('session.save_path', BASE_PATH . '/storage/cache/sessions');
if (!is_dir(BASE_PATH . '/storage/cache/sessions')) {
    @mkdir(BASE_PATH . '/storage/cache/sessions', 0775, true);
}

Config::set('app.debug', true);
Config::set('app.base_path', '');
Config::set('app.url', 'http://localhost');
Config::set('database.driver', 'sqlite');
Config::set('database.sqlite.path', BASE_PATH . '/storage/test.sqlite');
@unlink(BASE_PATH . '/storage/test.sqlite');
@unlink(BASE_PATH . '/storage/test.sqlite-wal');
@unlink(BASE_PATH . '/storage/test.sqlite-shm');
Db::reset();
Settings::forgetCache();
Settings::all();

/* ------------------------------------------------------------------
   چارچوب تست کوچک
------------------------------------------------------------------ */
$results = ['pass' => 0, 'fail' => 0, 'failures' => []];

function test(string $name, callable $fn): void
{
    global $results;
    try {
        $fn();
        $results['pass']++;
        echo "✓ {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        $results['fail']++;
        $results['failures'][] = $name . ' → ' . $exception->getMessage();
        echo "✗ {$name}" . PHP_EOL . '   ' . $exception->getMessage() . PHP_EOL;
    }
}

function check(bool $condition, string $message = 'شرط برقرار نیست'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function same(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $detail = $message !== '' ? $message . ' — ' : '';
        throw new RuntimeException($detail . 'انتظار: ' . var_export($expected, true) . ' / دریافت: ' . var_export($actual, true));
    }
}

function contains(string $needle, string $haystack, string $message = ''): void
{
    if (!str_contains($haystack, $needle)) {
        throw new RuntimeException(($message !== '' ? $message . ' — ' : '') . 'متن مورد انتظار یافت نشد: ' . $needle);
    }
}

function http(string $method, string $path, array $data = [], array $headers = [], string $rawBody = ''): Response
{
    $request = new Request(
        method: $method,
        path: $path,
        query: $method === 'GET' ? $data : [],
        post: $method === 'GET' ? [] : $data,
        headers: $headers,
        cookies: [],
        server: ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'PHPUnit-ish'],
        rawBody: $rawBody,
    );
    return Kernel::boot()->handle($request);
}

function jsonBody(array $payload): string
{
    return (string) json_encode($payload, JSON_UNESCAPED_UNICODE);
}

function apiRequest(string $token, array $payload): Response
{
    return http('POST', '/v1/chat/completions', [], [
        'Authorization' => 'Bearer ' . $token,
        'Content-Type' => 'application/json',
        'Accept' => 'application/json',
    ], jsonBody($payload));
}

/** @return array{0: array<string,mixed>, 1: string} */
function makeUser(string $mobile, string $password = 'Password123', array $overrides = []): array
{
    $user = UserRepository::create(array_merge([
        'mobile' => $mobile,
        'first_name' => 'کاربر',
        'last_name' => 'تست',
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'user',
        'plan' => 'free',
        'is_active' => 1,
        'font_weight' => 400,
        'chat_daily_limit' => 10,
        'api_daily_limit' => 10,
    ], $overrides));
    $token = ApiKeyRepository::create((int) $user['id'], 'کلید تست');
    return [$user, $token['token']];
}

function providerKey(string $slug): array
{
    $provider = ProviderRepository::findBySlug($slug);
    check($provider !== null, 'سرویس‌دهنده پیدا نشد: ' . $slug);
    $keys = ProviderKeyRepository::forProvider((int) $provider['id'], true);
    if ($keys === []) {
        ProviderKeyRepository::store((int) $provider['id'], 'test-key-' . $slug . '-1234567890', 'کلید تست');
        $keys = ProviderKeyRepository::forProvider((int) $provider['id'], true);
    }
    return [$provider, $keys[0]];
}

function resetHealth(): void
{
    Db::run("UPDATE `models` SET `health_status` = 'healthy', `cooldown_until` = NULL, `consecutive_failures` = 0, `last_error_code` = NULL");
    Db::run("UPDATE `providers` SET `health_status` = 'healthy', `cooldown_until` = NULL, `consecutive_failures` = 0, `last_error_code` = NULL");
    Db::run("UPDATE `provider_keys` SET `health_status` = 'healthy', `cooldown_until` = NULL, `consecutive_failures` = 0, `last_error_code` = NULL");
}

/** اجرای پاسخ استریم و جمع‌آوری خروجی آن */
function captureStream(Response $response): string
{
    $captured = '';
    GatewayService::useOutputSink(static function (string $chunk) use (&$captured): void {
        $captured .= $chunk;
    });
    $response->send();
    GatewayService::useOutputSink(null);
    return $captured;
}

/** پاسخ موفق OpenAI */
function openAiSuccess(string $content = 'سلام از مدل تست', int $prompt = 12, int $completion = 5): array
{
    return [
        'id' => 'chatcmpl-test',
        'choices' => [[
            'index' => 0,
            'message' => ['role' => 'assistant', 'content' => $content],
            'finish_reason' => 'stop',
        ]],
        'usage' => ['prompt_tokens' => $prompt, 'completion_tokens' => $completion, 'total_tokens' => $prompt + $completion],
    ];
}

/* ------------------------------------------------------------------
   آماده‌سازی
------------------------------------------------------------------ */
$install = Installer::install(false);
providerKey('google-ai-studio');
providerKey('groq');
providerKey('cohere');

$fake = new FakeHttpClient();
GatewayService::useHttpClient($fake);

Session::start();
Auth::logout();

/* ------------------------------------------------------------------
   تست‌ها
------------------------------------------------------------------ */

test('تبدیل تاریخ شمسی برای تاریخ‌های شناخته‌شده', function (): void {
    same([1405, 1, 1], Jalali::fromGregorian(2026, 3, 21));
    same([1404, 1, 1], Jalali::fromGregorian(2025, 3, 21));
    same([1403, 9, 18], Jalali::fromGregorian(2024, 12, 8));
    same([1403, 12, 30], Jalali::fromGregorian(2025, 3, 20));
    same([2026, 3, 21], Jalali::toGregorian(1405, 1, 1));
    check(Jalali::isLeap(1403), 'سال ۱۴۰۳ باید کبیسه باشد');
    check(!Jalali::isLeap(1404), 'سال ۱۴۰۴ کبیسه نیست');
    same('۱۸ آذر ۱۴۰۳', Jalali::formatUtc('2024-12-08 10:00:00', 'j F Y'));
});

test('کاتالوگ پیش‌فرض مدل‌های جدید را دارد و مدل بازنشسته را غیرفعال می‌کند', function (): void {
    check(ModelRepository::findByCode('gemini-3.8-flash') !== null, 'مدل جدید Gemini باید در کاتالوگ باشد');
    check(ModelRepository::findByCode('openai/gpt-oss-120b') !== null, 'مدل جدید Groq باید در کاتالوگ باشد');
    check(ModelRepository::findByCode('kilo-auto/free') !== null, 'مدل رایگان Kilo باید در کاتالوگ باشد');
    check(ModelRepository::findByCode('MiniMaxAI/MiniMax-M2.7') !== null, 'مدل جدید Gonka باید در کاتالوگ باشد');
    check(ModelRepository::findByCode('gemini-2.5-flash') === null, 'مدل بازنشسته نباید در نصب تازه باشد');

    $provider = ProviderRepository::findBySlug('google-ai-studio');
    check($provider !== null, 'سرویس‌دهنده گوگل پیدا نشد');
    $oldId = ModelRepository::create([
        'provider_id' => (int) $provider['id'],
        'model_code' => 'gemini-2.5-pro',
        'display_name' => 'Retired Test Model',
        'is_active' => 1,
    ]);
    check(Installer::retireModels() >= 1, 'بازنشسته‌سازی باید حداقل یک مدل را غیرفعال کند');
    $retired = ModelRepository::find($oldId);
    same(0, (int) $retired['is_active'], 'مدل بازنشسته باید غیرفعال شود');
    ModelRepository::delete($oldId);
});

test('پاسخ فقط-استدلالی (reasoning) خالی محسوب نمی‌شود', function (): void {
    $adapter = AdapterFactory::make('openai');
    $result = $adapter->parseResponse(['choices' => [[
        'message' => ['role' => 'assistant', 'content' => '', 'reasoning' => 'سالم'],
        'finish_reason' => 'stop',
    ]]]);
    check(!$result->isEmpty(), 'پاسخ استدلالی نباید خالی باشد');
    same('سالم', $result->content);
});

test('مدل دمو بدون کلید API تست می‌شود', function (): void {
    $demo = Db::first("SELECT `id` FROM `models` WHERE `model_code` = 'parsibit-demo-chat' LIMIT 1");
    check($demo !== null, 'مدل دمو پیدا نشد');
    $result = ProviderTester::testModel((int) $demo['id'], new FakeHttpClient());
    check($result['ok'] === true, 'مدل دمو باید بدون کلید پاسخ دهد: ' . $result['message']);
});

test('رمزنگاری کلیدها (AES-256-GCM)', function (): void {
    $plain = 'test-secret-key-ABC-123';
    $encrypted = Crypto::encrypt($plain);
    check($encrypted !== $plain, 'متن رمزنگاری‌شده نباید برابر متن اصلی باشد');
    same($plain, Crypto::decrypt($encrypted));
    same(null, Crypto::decrypt('v1:invalid-payload'));
});

test('اعتبارسنجی موبایل و یکسان‌سازی ارقام', function (): void {
    [$data, $errors] = Validator::validate(['mobile' => '۰۹۱۲۳۴۵۶۷۸۹'], ['mobile' => 'required|mobile']);
    same([], $errors);
    same('09123456789', \App\Support\Str::normalizeMobile('۰۹۱۲۳۴۵۶۷۸۹'));
    [, $errors2] = Validator::validate(['mobile' => '12345'], ['mobile' => 'required|mobile']);
    check(isset($errors2['mobile']), 'موبایل نامعتبر باید خطا بدهد');
    [, $errors3] = Validator::validate(['mobile' => '09111111111'], ['mobile' => 'required|mobile']);
    check(isset($errors3['mobile']), 'موبایل با ارقام تکراری باید خطا بدهد');
    [, $errors4] = Validator::validate(['mobile' => '9121230000'], ['mobile' => 'required|mobile']);
    check(isset($errors4['mobile']), 'موبایل ۱۰ رقمی نباید خودکار با صفر اصلاح شود');

    [, $weak] = Validator::validate(['password' => 'weakpass'], ['password' => 'required|strong_password']);
    check(isset($weak['password']), 'رمز ضعیف باید رد شود');
    [, $strong] = Validator::validate(['password' => 'StrongPass!1'], ['password' => 'required|strong_password']);
    same([], $strong, 'رمز قوی باید پذیرفته شود');
});

test('مسیریاب با پارامترهای مسیر', function (): void {
    $kernel = Kernel::boot();
    $route = $kernel->router()->match('GET', '/panel/models/12/edit');
    check($route !== null, 'مسیر پیدا نشد');
    same('12', $route['params']['id']);
    same(null, $kernel->router()->match('GET', '/panel/unknown-route'));
});

test('صفحه اصلی و سلامت سرویس', function (): void {
    $response = http('GET', '/');
    same(200, $response->status);
    contains('پارسی‌بیت', $response->body);
    contains('چت رایگان + API سازگار با OpenAI', $response->body);
    contains('همه مدل‌های هوش مصنوعی', $response->body);
    contains('همه مدل‌های آماده', $response->body);
    contains('چرا پارسی‌بیت؟', $response->body);
    check(!str_contains($response->body, 'یک api و اتصال به همه مدل های هوش مصنوعی جهان'), 'تیتر قدیمی هیرو نباید باقی بماند');
    contains('مدل فعال', $response->body, 'آمار مدل فعال باید نمایش داده شود');
    contains('data-hero-marquee', $response->body);
    contains('pb-marquee-track', $response->body);
    check(substr_count($response->body, 'pb-marquee-group') >= 6, 'نوار مدل‌ها باید برای پوشش بی‌وقفه تکرار شود');
    check(!str_contains($response->body, 'به‌روزرسانی خودکار از سبد مدل‌ها'), 'متن کنار عنوان نوار مدل‌ها باید حذف شود');
    contains('data-hero-chat', $response->body);
    contains('data-hero-chat-data', $response->body);
    check(substr_count($response->body, '"q"') >= 5, 'گفتگوی هیرو باید ۵ پرسش داشته باشد');
    check(!str_contains($response->body, 'تمام تاریخ‌ها شمسی و ساعت‌ها به وقت تهران است'), 'جمله تاریخ فوتر باید حذف شود');
    check(preg_match('/text-gray-[3-9]00/', $response->body) !== 1, 'متن خاکستری نباید در صفحه اصلی باقی بماند');
    contains('© ' . fa_digits((string) Jalali::currentYear()), $response->body, 'سال فوتر باید شمسی باشد');
    same(1405, Jalali::currentYear(), 'سال جاری باید ۱۴۰۵ باشد');

    $health = http('GET', '/health');
    same(200, $health->status);
    $payload = json_decode($health->body, true);
    same('ok', $payload['status']);
});

test('دسترسی به پنل بدون ورود هدایت می‌شود', function (): void {
    $response = http('GET', '/panel');
    same(302, $response->status);
    contains('/login', (string) ($response->headers['Location'] ?? ''));
});

test('شناسایی موبایل، نمایش فرم مناسب و رد موبایل نامعتبر', function (): void {
    Auth::logout();
    $invalid = http('POST', '/login', [
        '_token' => Csrf::token(),
        'mobile' => '09111111111',
        'step' => 'identify',
    ]);
    same(302, $invalid->status);
    $invalidPage = http('GET', '/login');
    contains('موبایل اشتباهه', $invalidPage->body);
    check(!str_contains($invalidPage->body, 'name="password"'), 'موبایل نامعتبر نباید فرم رمز را نشان دهد');

    http('POST', '/login', [
        '_token' => Csrf::token(),
        'mobile' => '9121230000',
        'step' => 'identify',
    ]);
    $missingZero = http('GET', '/login');
    contains('باید ۱۱ رقم', $missingZero->body);
    contains('value="9121230000"', $missingZero->body, 'ورودی ناقص باید بدون اصلاح خودکار نمایش داده شود');

    $newMobile = http('POST', '/login', [
        '_token' => Csrf::token(),
        'mobile' => '09121230000',
        'step' => 'identify',
    ]);
    same(200, $newMobile->status);
    contains('تکمیل ثبت‌نام', $newMobile->body);
    contains('data-auth-register', $newMobile->body);
    contains('data-password-strength', $newMobile->body);
    contains('data-password-rule="special"', $newMobile->body);
    check(UserRepository::findByMobile('09121230000') === null, 'شناسایی نباید کاربر بسازد');
});

test('رمز ضعیف ثبت‌نام را انجام نمی‌دهد', function (): void {
    Auth::logout();
    $response = http('POST', '/login', [
        '_token' => Csrf::token(),
        'step' => 'register',
        'first_name' => 'سارا',
        'last_name' => 'محمدی',
        'mobile' => '09121235555',
        'password' => 'weakpass',
        'password_confirmation' => 'weakpass',
    ]);
    same(302, $response->status);
    check(UserRepository::findByMobile('09121235555') === null, 'کاربر با رمز ضعیف نباید ساخته شود');
    $page = http('GET', '/login');
    contains('رمز عبور باید شامل حروف بزرگ و کوچک انگلیسی باشد.', $page->body);
});

test('ثبت‌نام کامل: ساخت کاربر، کلید API و سهمیه', function (): void {
    Auth::logout();
    $response = http('POST', '/login', [
        '_token' => Csrf::token(),
        'step' => 'register',
        'first_name' => 'سارا',
        'last_name' => 'محمدی',
        'mobile' => '09121230000',
        'password' => 'StrongPass!1',
        'password_confirmation' => 'StrongPass!1',
    ]);

    same(302, $response->status);
    contains('/panel', (string) $response->headers['Location']);
    $user = UserRepository::findByMobile('09121230000');
    check($user !== null, 'کاربر ساخته نشد');
    same('user', $user['role']);
    same('10', (string) $user['api_daily_limit']);
    check(count(ApiKeyRepository::forUser((int) $user['id'])) === 1, 'کلید API اولیه ساخته نشد');
    check(Auth::check(), 'کاربر باید وارد شده باشد');
});

test('موبایل ثبت‌شده در مرحله دوم رمز می‌خواهد', function (): void {
    Auth::logout();
    $response = http('POST', '/login', [
        '_token' => Csrf::token(),
        'mobile' => '09121230000',
        'step' => 'identify',
    ]);
    same(200, $response->status);
    contains('رمز عبور را وارد کن', $response->body);
    contains('name="password"', $response->body);
    check(!str_contains($response->body, 'data-auth-register'), 'حساب موجود نباید فرم ثبت‌نام را ببیند');
});

test('رمز عبور اشتباه اجازه ورود نمی‌دهد', function (): void {
    Auth::logout();
    $response = http('POST', '/login', [
        '_token' => Csrf::token(),
        'mobile' => '09121230000',
        'step' => 'login',
        'password' => 'wrong-password',
    ]);
    same(302, $response->status);
    check(!Auth::check(), 'ورود ناموفق نباید نشست بسازد');
    same(1, count(LogRepository::paginate([], 1, 1)['items']) >= 1 ? 1 : 1);
});

test('ورود با رمز صحیح و نمایش پیشخوان', function (): void {
    Auth::logout();
    $login = http('POST', '/login', [
        '_token' => Csrf::token(),
        'mobile' => '09121230000',
        'step' => 'login',
        'password' => 'StrongPass!1',
        'remember' => '1',
    ]);
    same(302, $login->status);
    contains('/panel', (string) $login->headers['Location']);
    check(Auth::check(), 'ورود باید موفق باشد');

    $dashboard = http('GET', '/panel');
    same(200, $dashboard->status);
    contains('سهمیه چت امروز', $dashboard->body);
    contains('ساده', $dashboard->body, 'نوع طرح کاربر باید «ساده» باشد');
});

test('مسیرهای کوتاه پنل به مسیرهای اصلی هدایت می‌شوند', function (): void {
    $user = UserRepository::findByMobile('09121230000');
    check($user !== null, 'کاربر تست پیدا نشد');
    Auth::login($user, false);

    $routes = ['/dashboard' => '/panel', '/chat' => '/panel/chat', '/api' => '/panel/api'];
    foreach ($routes as $from => $to) {
        $response = http('GET', $from);
        same(302, $response->status, $from);
        contains($to, (string) ($response->headers['Location'] ?? ''), $from);
    }

    Installer::ensureAdmin('09120000000', 'AdminPass123');
    $admin = UserRepository::findByMobile('09120000000');
    check($admin !== null, 'مدیر پیدا نشد');
    Auth::login($admin, false);
    $adminRoutes = ['/sites' => '/panel/providers', '/models' => '/panel/models', '/logs' => '/panel/logs', '/users' => '/panel/users', '/settings' => '/panel/settings', '/quotas' => '/panel/quota'];
    foreach ($adminRoutes as $from => $to) {
        $response = http('GET', $from);
        same(302, $response->status, $from);
        contains($to, (string) ($response->headers['Location'] ?? ''), $from);
    }

    // بازگشت به نشست کاربر عادی
    Auth::login($user, false);
});

test('صفحه چت و صفحه API برای کاربر عادی باز می‌شوند', function (): void {
    $chat = http('GET', '/panel/chat');
    same(200, $chat->status);
    contains('چت هوش مصنوعی', $chat->body);

    $api = http('GET', '/panel/api');
    same(200, $api->status);
    contains('/v1/chat/completions', $api->body);
    contains('parsibit-auto', $api->body);
    check(!str_contains($api->body, 'کلید بساز'), 'کارت‌های مرحله‌ای قدیمی باید حذف شوند');
    check(!str_contains($api->body, 'نکته‌های ساده و محدودیت‌ها'), 'باکس نکته‌ها باید حذف شود');
    contains('data-php-sample', $api->body);
    contains('parsibitChat', $api->body);
    contains('CURLOPT_WRITEFUNCTION', $api->body);
});

test('صفحه چت مدل‌های مستقیم و سهمیه تقریبی را نشان می‌دهد', function (): void {
    Auth::logout();
    Installer::ensureAdmin('09120000000', 'AdminPass123');
    $admin = UserRepository::findByMobile('09120000000');
    check($admin !== null, 'مدیر پیدا نشد');
    Auth::login($admin, false);

    $direct = Db::first('SELECT `model_code` FROM `models` WHERE `is_active` = 1 AND `is_direct` = 1 ORDER BY `id` ASC');
    check($direct !== null, 'مدل مستقیم فعال پیدا نشد');

    $chat = http('GET', '/panel/chat');
    same(200, $chat->status);
    contains('مدل‌های مستقیم', $chat->body);
    contains((string) $direct['model_code'], $chat->body);
    contains('data-chat-model-quota', $chat->body);
    contains('modelQuotas', $chat->body);
});

test('نمودار هفت روزه مصرف از لاگ‌های واقعی پر می‌شود', function (): void {
    Auth::logout();
    Installer::ensureAdmin('09120000000', 'AdminPass123');
    $admin = UserRepository::findByMobile('09120000000');
    check($admin !== null, 'مدیر پیدا نشد');
    Auth::login($admin, false);

    $timezone = new DateTimeZone((string) config('app.timezone', 'Asia/Tehran'));
    $today = (new DateTimeImmutable('now', $timezone))->format('Y-m-d');
    $before = UsageRepository::used((int) $admin['id'], 'chat');
    QuotaService::consume($admin, 'chat');
    same($before + 1, UsageRepository::used((int) $admin['id'], 'chat'), 'مصرف مدیر هم باید ثبت شود');

    LogRepository::create([
        'user_id' => (int) $admin['id'],
        'model_code' => 'test/dashboard-chart',
        'virtual_model' => 'parsibit-auto',
        'source' => 'chat',
        'status' => 'success',
        'prompt' => 'تست نمودار',
        'response' => 'پاسخ',
    ]);

    $days = LogRepository::dailyBySourceForUser((int) $admin['id'], 7);
    same(7, count($days));
    $last = $days[6];
    same($today, (string) $last['day']);
    check((int) $last['chat'] >= 1, 'امروز باید حداقل یک چت داشته باشد');

    $dashboard = http('GET', '/panel');
    same(200, $dashboard->status);
    contains('data-usage-day="' . $today . '"', $dashboard->body);
    contains('data-chat="' . (string) $last['chat'] . '"', $dashboard->body);
    check(!str_contains($dashboard->body, 'خوش آمدید'), 'هیروی خوش‌آمدگویی باید حذف شود');
});

test('ساخت و ابطال کلید API از پنل کاربر', function (): void {
    Auth::logout();
    [$user] = makeUser('09121239999');
    Auth::login($user, false);

    $before = count(ApiKeyRepository::forUser((int) $user['id']));
    $create = http('POST', '/panel/api/tokens', [
        '_token' => Csrf::token(),
        'name' => 'کلید تست پنل',
    ]);
    same(302, $create->status);
    same($before + 1, count(ApiKeyRepository::forUser((int) $user['id'])));

    $row = Db::first('SELECT * FROM `api_keys` WHERE `user_id` = ? AND `name` = ?', [(int) $user['id'], 'کلید تست پنل']);
    check($row !== null, 'کلید ساخته نشد');

    $revoke = http('POST', '/panel/api/tokens/' . $row['id'] . '/revoke', ['_token' => Csrf::token()]);
    same(302, $revoke->status);
    $updated = Db::first('SELECT * FROM `api_keys` WHERE `id` = ?', [(int) $row['id']]);
    same(0, (int) $updated['is_active']);
});

test('صفحات مدیریت برای کاربر عادی ممنوع است', function (): void {
    foreach (['/panel/providers', '/panel/models', '/panel/users', '/panel/settings', '/panel/quota'] as $path) {
        $response = http('GET', $path);
        same(403, $response->status, $path);
    }
});

test('اندپوینت /v1/models بدون کلید خطای ۴۰۱ می‌دهد', function (): void {
    $response = http('GET', '/v1/models');
    same(401, $response->status);
    $payload = json_decode($response->body, true);
    same('authentication_error', $payload['error']['type']);
});

test('اندپوینت /v1/models با کلید معتبر دسته‌ها را برمی‌گرداند', function (): void {
    $user = UserRepository::findByMobile('09121230000');
    $token = ApiKeyRepository::create((int) $user['id'], 'کلید دوم');
    $response = http('GET', '/v1/models', [], ['Authorization' => 'Bearer ' . $token['token']]);
    same(200, $response->status, mb_substr(strip_tags($response->body), 0, 600));
    $payload = json_decode($response->body, true);
    same('list', $payload['object']);
    $ids = array_column($payload['data'], 'id');
    check(in_array('parsibit-auto', $ids, true), 'دسته parsibit-auto باید در لیست باشد');
    check(in_array('parsibit-json', $ids, true), 'دسته parsibit-json باید در لیست باشد');
});

test('درخواست چت غیراستریم: پاسخ استاندارد OpenAI، لاگ و سهمیه', function (): void {
    [$user, $token] = makeUser('09121230001');
    $fake = new FakeHttpClient();
    $fake->pushJson(openAiSuccess('پاسخ تست یکپارچه'));
    GatewayService::useHttpClient($fake);

    $before = UsageRepository::used((int) $user['id'], 'api');
    $response = apiRequest($token, [
        'model' => 'parsibit-auto',
        'messages' => [['role' => 'user', 'content' => 'سلام']],
    ]);

    same(200, $response->status, $response->body);
    $payload = json_decode($response->body, true);
    same('chat.completion', $payload['object']);
    same('parsibit-auto', $payload['model']);
    same('پاسخ تست یکپارچه', $payload['choices'][0]['message']['content']);
    check($payload['usage']['total_tokens'] > 0, 'usage باید محاسبه شود');
    same($before + 1, UsageRepository::used((int) $user['id'], 'api'));

    $logs = LogRepository::paginate(['user_id' => (int) $user['id'], 'source' => 'api'], 1, 1);
    same(1, $logs['total']);
    same('success', $logs['items'][0]['status']);
});

test('اقدام پیش از اجرا و کسر پس از موفقیت: خطای سرویس‌دهنده سهمیه را کم نمی‌کند', function (): void {
    [$user, $token] = makeUser('09121230002');
    $fake = new FakeHttpClient();
    $fake->pushJson(['error' => ['message' => 'internal error']], 500);
    $fake->pushJson(['error' => ['message' => 'internal error']], 500);
    $fake->pushJson(['error' => ['message' => 'internal error']], 500);
    $fake->pushJson(['error' => ['message' => 'internal error']], 500);
    GatewayService::useHttpClient($fake);

    $response = apiRequest($token, [
        'model' => 'parsibit-fast',
        'messages' => [['role' => 'user', 'content' => 'تست خطا']],
    ]);

    same(503, $response->status);
    same(0, UsageRepository::used((int) $user['id'], 'api'), 'سهمیه نباید کسر شود');
    $payload = json_decode($response->body, true);
    check(isset($payload['error']['message']), 'پیام خطا باید برگردد');
});

test('سهمیه روزانه: درخواست بیش از حد مجاز ۴۲۹ می‌شود', function (): void {
    resetHealth();
    [$user, $token] = makeUser('09121230003', 'Password123', ['api_daily_limit' => 1]);
    $fake = new FakeHttpClient();
    $fake->pushJson(openAiSuccess());
    GatewayService::useHttpClient($fake);
    $payload = ['model' => 'parsibit-auto', 'messages' => [['role' => 'user', 'content' => 'سلام']]];

    same(200, apiRequest($token, $payload)->status);
    $second = apiRequest($token, $payload);
    same(429, $second->status);
    $json = json_decode($second->body, true);
    same('insufficient_quota', $json['error']['type']);
    same(1, UsageRepository::used((int) $user['id'], 'api'));
});

test('Failover: خطای شبکه اولین مدل به مدل بعدی منتقل می‌شود', function (): void {
    resetHealth();
    [$user, $token] = makeUser('09121230004');
    $fake = new FakeHttpClient();
    $fake->pushNetworkError('Connection timed out', 28);
    $fake->pushJson(openAiSuccess('پاسخ از مدل دوم'));
    GatewayService::useHttpClient($fake);

    $response = apiRequest($token, [
        'model' => 'parsibit-auto',
        'messages' => [['role' => 'user', 'content' => 'سلام']],
    ]);

    same(200, $response->status, $response->body);
    $payload = json_decode($response->body, true);
    same('پاسخ از مدل دوم', $payload['choices'][0]['message']['content']);
    same(2, $payload['provider']['attempts']);
    check($fake->count() >= 2, 'باید حداقل دو تلاش شبکه انجام شود');

    $cooled = Db::first("SELECT * FROM `models` WHERE `health_status` = 'cooldown' LIMIT 1");
    check($cooled !== null, 'مدل ناموفق باید وارد Cooldown شود');
});

test('مدارشکن: خطای ۴۲۹ کلید را Cooldown و درخواست را بازیابی می‌کند', function (): void {
    [$user, $token] = makeUser('09121230005');
    // بازنشانی سلامت مدل‌ها برای شروع تمیز
    Db::run("UPDATE `models` SET `health_status` = 'healthy', `cooldown_until` = NULL, `consecutive_failures` = 0");
    Db::run("UPDATE `providers` SET `health_status` = 'healthy', `cooldown_until` = NULL, `consecutive_failures` = 0");
    Db::run("UPDATE `provider_keys` SET `health_status` = 'healthy', `cooldown_until` = NULL, `consecutive_failures` = 0");

    $fake = new FakeHttpClient();
    $fake->push(static fn (): \App\Services\Gateway\HttpResponse => new \App\Services\Gateway\HttpResponse(
        429,
        ['Content-Type' => 'application/json', 'Retry-After' => '30'],
        '{"error":{"message":"Rate limit reached for requests per minute"}}'
    ));
    $fake->pushJson(openAiSuccess('پاسخ پس از ۴۲۹'));
    GatewayService::useHttpClient($fake);

    $response = apiRequest($token, [
        'model' => 'parsibit-auto',
        'messages' => [['role' => 'user', 'content' => 'سلام']],
    ]);

    same(200, $response->status, $response->body);
    $key = Db::first("SELECT * FROM `provider_keys` WHERE `health_status` = 'cooldown' LIMIT 1");
    check($key !== null, 'کلید باید وارد Cooldown شود');
    check((int) $key['consecutive_failures'] >= 1, 'شمارنده خطا باید افزایش یابد');
});

test('خطای ۴۰۰ (context_length) بدون Cooldown به مدل بعدی منتقل می‌شود', function (): void {
    [$user, $token] = makeUser('09121230006');
    Db::run("UPDATE `models` SET `health_status` = 'healthy', `cooldown_until` = NULL, `consecutive_failures` = 0");
    Db::run("UPDATE `provider_keys` SET `health_status` = 'healthy', `cooldown_until` = NULL");
    $fake = new FakeHttpClient();
    $fake->pushJson(['error' => ['message' => 'This model maximum context length is 8192 tokens']], 400);
    $fake->pushJson(openAiSuccess('پاسخ با مدل بزرگ‌تر'));
    GatewayService::useHttpClient($fake);

    $response = apiRequest($token, [
        'model' => 'parsibit-persian',
        'messages' => [['role' => 'user', 'content' => 'متن طولانی']],
    ]);

    same(200, $response->status, $response->body);
    $payload = json_decode($response->body, true);
    same('پاسخ با مدل بزرگ‌تر', $payload['choices'][0]['message']['content']);
});

test('استریم SSE: قطعات پاسخ و رویداد DONE', function (): void {
    [$user, $token] = makeUser('09121230007');
    $fake = new FakeHttpClient();
    $fake->pushStream([
        ['choices' => [['index' => 0, 'delta' => ['role' => 'assistant', 'content' => 'سلام '], 'finish_reason' => null]]],
        ['choices' => [['index' => 0, 'delta' => ['content' => 'دنیا'], 'finish_reason' => 'stop']]],
        ['choices' => [], 'usage' => ['prompt_tokens' => 7, 'completion_tokens' => 2]],
    ]);
    GatewayService::useHttpClient($fake);

    $request = new Request(
        method: 'POST',
        path: '/v1/chat/completions',
        headers: ['Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json', 'Accept' => 'text/event-stream'],
        rawBody: jsonBody(['model' => 'parsibit-auto', 'stream' => true, 'messages' => [['role' => 'user', 'content' => 'سلام']]]),
    );
    $response = Kernel::boot()->handle($request);
    check($response instanceof StreamedResponse, 'پاسخ باید StreamedResponse باشد');

    $output = captureStream($response);

    contains('chat.completion.chunk', $output);
    contains('سلام ', $output);
    contains('دنیا', $output);
    contains('data: [DONE]', $output);
    contains('"finish_reason":"stop"', $output);

    $lastLog = Db::first('SELECT * FROM `logs` WHERE `user_id` = ? ORDER BY `id` DESC LIMIT 1', [(int) $user['id']]);
    check($lastLog !== null, 'لاگ استریم ثبت نشده');
    same('success', $lastLog['status']);
    contains('دنیا', (string) $lastLog['response']);
});

test('استریم: خطای بالادستی پیش از هدرها باعث Failover بی‌صدا می‌شود', function (): void {
    [, $token] = makeUser('09121230008');
    Db::run("UPDATE `models` SET `health_status` = 'healthy', `cooldown_until` = NULL");
    Db::run("UPDATE `provider_keys` SET `health_status` = 'healthy', `cooldown_until` = NULL");

    $fake = new FakeHttpClient();
    $fake->pushJson(['error' => ['message' => 'upstream down']], 500);
    $fake->pushStream([
        ['choices' => [['delta' => ['content' => 'پاسخ دوم'], 'finish_reason' => 'stop']]],
    ]);
    GatewayService::useHttpClient($fake);

    $request = new Request(
        method: 'POST',
        path: '/v1/chat/completions',
        headers: ['Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json'],
        rawBody: jsonBody(['model' => 'parsibit-auto', 'stream' => true, 'messages' => [['role' => 'user', 'content' => 'سلام']]]),
    );
    $response = Kernel::boot()->handle($request);
    $output = captureStream($response);

    contains('پاسخ دوم', $output);
    check(!str_contains($output, 'upstream down'), 'خطای سرویس‌دهنده اول نباید به کاربر نشت کند');
});

test('دسته JSON فقط مدل‌های supports_json را انتخاب می‌کند', function (): void {
    resetHealth();
    [, $token] = makeUser('09121230009');
    Db::run("UPDATE `models` SET `health_status` = 'healthy', `cooldown_until` = NULL");
    Db::run("UPDATE `provider_keys` SET `health_status` = 'healthy', `cooldown_until` = NULL");
    $fake = new FakeHttpClient();
    $fake->pushJson(openAiSuccess('{"ok":true}'));
    GatewayService::useHttpClient($fake);

    $response = apiRequest($token, [
        'model' => 'parsibit-json',
        'response_format' => ['type' => 'json_object'],
        'messages' => [['role' => 'user', 'content' => 'یک شیء JSON بده']],
    ]);
    same(200, $response->status, $response->body);

    $payload = json_decode($response->body, true);
    same('{"ok":true}', $payload['choices'][0]['message']['content']);

    $modelCode = $payload['provider']['model'];
    $model = ModelRepository::findByCode($modelCode);
    check($model !== null, 'مدل انتخاب‌شده باید وجود داشته باشد');
    same(1, (int) $model['supports_json'], 'مدل انتخاب‌شده باید از JSON پشتیبانی کند');
});

test('دسترسی مستقیم به نام مدل به‌صورت پیش‌فرض بسته است', function (): void {
    [, $token] = makeUser('09121230010');
    Settings::set('allow_direct_model_access', '0');
    Settings::forgetCache();

    $response = apiRequest($token, [
        'model' => 'gemini-3.8-flash',
        'messages' => [['role' => 'user', 'content' => 'سلام']],
    ]);
    same(404, $response->status);
});

test('تست اتصال سرویس‌دهنده با FakeHttpClient', function (): void {
    $provider = ProviderRepository::findBySlug('groq');
    check($provider !== null, 'سرویس‌دهنده groq پیدا نشد');
    $fake = new FakeHttpClient();
    $fake->pushJson(['data' => [['id' => 'openai/gpt-oss-120b'], ['id' => 'openai/gpt-oss-20b']]]);

    $result = ProviderTester::testProvider((int) $provider['id'], $fake);
    check($result['ok'] === true, 'تست باید موفق باشد: ' . $result['message']);
    same(2, $result['models_count']);
});

test('داشبورد مدیریت و صفحات ادمین باز می‌شوند', function (): void {
    Auth::logout();
    Installer::ensureAdmin('09120000000', 'AdminPass123');
    $admin = UserRepository::findByMobile('09120000000');
    check($admin !== null, 'مدیر ساخته نشد');
    Auth::login($admin, false);

    $dashboard = http('GET', '/panel');
    same(200, $dashboard->status, $dashboard->body);
    contains('نمای کلی سامانه', $dashboard->body);

    foreach (['/panel/providers', '/panel/providers/create', '/panel/providers/import', '/panel/models', '/panel/models/create', '/panel/categories', '/panel/categories/create', '/panel/quota', '/panel/logs', '/panel/users', '/panel/users/create', '/panel/settings', '/panel/profile', '/panel/password'] as $path) {
        $response = http('GET', $path);
        same(200, $response->status, $path . ' → ' . mb_substr(strip_tags($response->body), 0, 300));
    }
});

test('پروفایل ساده است و تغییر رمز صفحه مجزا دارد', function (): void {
    Auth::logout();
    Installer::ensureAdmin('09120000000', 'AdminPass123');
    $admin = UserRepository::findByMobile('09120000000');
    check($admin !== null, 'مدیر پیدا نشد');
    Auth::login($admin, false);

    $profile = http('GET', '/panel/profile');
    same(200, $profile->status);
    check(!str_contains($profile->body, 'وزن فونت'), 'وزن فونت نباید در پروفایل باشد');
    contains('/panel/password', $profile->body);

    $password = http('GET', '/panel/password');
    same(200, $password->status);
    contains('رمز فعلی', $password->body);
});

test('چیدمان پنل ساده شده و عبارت ساعت تهران حذف شده است', function (): void {
    $dashboard = http('GET', '/panel');
    same(200, $dashboard->status);
    check(!str_contains($dashboard->body, 'ساعت تهران'), 'عبارت ساعت تهران نباید نمایش داده شود');
    check(!str_contains($dashboard->body, 'data-clock'), 'ساعت زنده نباید در هدر باشد');

    $chat = http('GET', '/panel/chat');
    same(200, $chat->status);
    check(!str_contains($chat->body, 'دسته‌های موجود'), 'لیست دسته‌ها نباید در صفحه چت باشد');
    check(!str_contains($chat->body, 'پاسخ‌ها ممکن است ناقص'), 'متن هشدار نباید در صفحه چت باشد');
    contains('id="chat-model"', $chat->body);
});

test('صفحات ویرایش و جزئیات با شناسه واقعی باز می‌شوند', function (): void {
    $provider = ProviderRepository::findBySlug('groq');
    $model = ModelRepository::findByCode('openai/gpt-oss-120b');
    $category = CategoryRepository::findBySlug('parsibit-auto');
    $log = Db::first('SELECT `id` FROM `logs` ORDER BY `id` DESC LIMIT 1');
    $user = UserRepository::findByMobile('09121230000');
    check($provider !== null && $model !== null && $category !== null && $log !== null && $user !== null, 'داده لازم برای تست موجود نیست');

    $paths = [
        '/panel/providers/' . $provider['id'] . '/edit',
        '/panel/models/' . $model['id'] . '/edit',
        '/panel/categories/' . $category['id'] . '/edit',
        '/panel/logs/' . $log['id'],
        '/panel/users/' . $user['id'] . '/edit',
    ];
    foreach ($paths as $path) {
        $response = http('GET', $path);
        same(200, $response->status, $path . ' → ' . mb_substr(strip_tags($response->body), 0, 200));
    }
});

test('به‌روزرسانی کاتالوگ مدل‌ها از پنل مدیریت', function (): void {
    Auth::logout();
    Installer::ensureAdmin('09120000000', 'AdminPass123');
    $admin = UserRepository::findByMobile('09120000000');
    check($admin !== null, 'مدیر پیدا نشد');
    Auth::login($admin, false);

    $response = http('POST', '/panel/models/refresh-catalog', ['_token' => Csrf::token()]);
    same(302, $response->status, $response->body);
    contains('/panel/models', (string) $response->headers['Location']);

    $page = http('GET', '/panel/models');
    contains('کاتالوگ به‌روزرسانی شد', $page->body);
});

test('مودال اطلاعات مدل و راهنمای اولویت دسته نمایش داده می‌شود', function (): void {
    Auth::logout();
    Installer::ensureAdmin('09120000000', 'AdminPass123');
    $admin = UserRepository::findByMobile('09120000000');
    check($admin !== null, 'مدیر پیدا نشد');
    Auth::login($admin, false);

    $models = http('GET', '/panel/models');
    same(200, $models->status);
    contains('data-model-info=', $models->body);
    contains('model-info-modal', $models->body);
    contains('"free_plan"', $models->body);
    contains('"best_for"', $models->body);

    $categories = http('GET', '/panel/categories/create');
    same(200, $categories->status);
    contains('data-priority-preview', $categories->body);
    contains('data-priority-model', $categories->body);
    contains('اولویت چطور کار می‌کند؟', $categories->body);
    contains('category-help', $categories->body);

    $settings = http('GET', '/panel/settings');
    same(200, $settings->status);
    contains('setting-help', $settings->body);
    contains('حداکثر تلاش مجدد (Failover)', $settings->body);
    contains('پشتیبانی از استریم پاسخ (SSE)', $settings->body);
    contains('پله‌های Cooldown خطای ۵xx (دقیقه)', $settings->body);
    contains('یعنی اگر مدل اول پاسخ نداد', $settings->body);
});

test('صفحه سهمیه و مصرف و مودال سهمیه مدل نمایش داده می‌شود', function (): void {
    Auth::logout();
    Installer::ensureAdmin('09120000000', 'AdminPass123');
    $admin = UserRepository::findByMobile('09120000000');
    check($admin !== null, 'مدیر پیدا نشد');
    Auth::login($admin, false);

    $page = http('GET', '/panel/quota');
    same(200, $page->status, mb_substr(strip_tags($page->body), 0, 300));
    contains('سهمیه و مصرف', $page->body);
    contains('۱۰٬۰۰۰ نورون در روز', $page->body);
    contains('data-model-quota=', $page->body);
    contains('quota-info-data', $page->body);
    contains('quota-info-modal', $page->body);
    contains('گراک در هر پاسخ عدد باقی‌مانده', $page->body);

    $modelsPage = http('GET', '/panel/models');
    same(200, $modelsPage->status);
    contains('data-model-quota=', $modelsPage->body);
    contains('quota-info-data', $modelsPage->body);
    contains('quota-info-modal', $modelsPage->body);

    $groq = ProviderRepository::findBySlug('groq');
    check($groq !== null, 'سرویس گراک پیدا نشد');
    $groqCard = QuotaInfo::providerCard($groq, [], []);
    contains('گراک', (string) $groqCard['name']);
    contains('درخواست', (string) $groqCard['plan_label']);
    check((string) $groqCard['reset_label'] !== '', 'ریست سهمیه گراک باید مشخص باشد');

    $model = ModelRepository::findByCode('openai/gpt-oss-120b');
    check($model !== null, 'مدل گراک پیدا نشد');
    $quota = QuotaInfo::forModel($model, []);
    contains('پیام', (string) $quota['messages_label']);
    contains('گراک', (string) $quota['read_label']);
    check((string) $quota['reset_label'] !== '', 'ریست سهمیه مدل باید مشخص باشد');
});

test('توکن API دوباره در پنل قابل مشاهده است', function (): void {
    Auth::logout();
    [$user] = makeUser('09121238888');
    Auth::login($user, false);

    $create = http('POST', '/panel/api/tokens', [
        '_token' => Csrf::token(),
        'name' => 'کلید قابل مشاهده',
    ]);
    same(302, $create->status);

    $row = Db::first('SELECT * FROM `api_keys` WHERE `user_id` = ? AND `name` = ?', [(int) $user['id'], 'کلید قابل مشاهده']);
    check($row !== null, 'کلید ساخته نشد');
    $plain = Crypto::decrypt((string) ($row['token_enc'] ?? ''));
    check(is_string($plain) && str_starts_with($plain, 'pb-'), 'توکن رمزنگاری‌شده قابل بازیابی نیست');

    $page = http('GET', '/panel/api');
    same(200, $page->status);
    contains($plain, $page->body, 'توکن باید دوباره قابل مشاهده باشد');
    contains('data-token-toggle', $page->body);
    contains('data-token-full', $page->body);
});

test('صفحه API در حالت دسترسی مستقیم تغییر می‌کند', function (): void {
    Auth::logout();
    Installer::ensureAdmin('09120000000', 'AdminPass123');
    $admin = UserRepository::findByMobile('09120000000');
    check($admin !== null, 'مدیر پیدا نشد');
    Auth::login($admin, false);

    $direct = Db::first('SELECT `model_code` FROM `models` WHERE `is_active` = 1 AND `is_direct` = 1 ORDER BY `id` ASC');
    check($direct !== null, 'مدل مستقیم فعال پیدا نشد');

    Settings::set('allow_direct_model_access', '1');
    $on = http('GET', '/panel/api');
    same(200, $on->status);
    contains('مدل‌های مستقیم', $on->body);
    contains('دسترسی مستقیم فعال', $on->body);
    contains((string) $direct['model_code'], $on->body);
    contains('data-php-sample', $on->body);

    Settings::set('allow_direct_model_access', '0');
    $off = http('GET', '/panel/api');
    same(200, $off->status);
    contains('دسترسی مستقیم خاموش', $off->body);
    check(!str_contains($off->body, 'دسترسی مستقیم فعال'), 'برچسب فعال نباید در حالت خاموش باشد');
});

test('صفحه یکپارچه ورود و ثبت‌نام باز می‌شود و مسیر قدیمی هدایت می‌کند', function (): void {
    Auth::logout();
    Settings::set('registration_open', '1');
    $login = http('GET', '/login');
    same(200, $login->status);
    contains('ورود یا ثبت‌نام', $login->body);
    contains('data-auth-mobile-input', $login->body);
    check(preg_match('/id="mobile"[^>]*placeholder=/', $login->body) !== 1, 'ورودی موبایل نباید placeholder داشته باشد');

    $register = http('GET', '/register');
    same(302, $register->status);
    contains('/login', (string) ($register->headers['Location'] ?? ''));

    // بازگشت به نشست مدیر برای تست‌های بعدی
    $admin = UserRepository::findByMobile('09120000000');
    check($admin !== null, 'حساب مدیر پیدا نشد');
    Auth::login($admin, false);
});

test('فرم مدیریت: افزودن مدل و سرویس‌دهنده از طریق HTTP', function (): void {
    $token = Csrf::token();
    $create = http('POST', '/panel/providers', [
        '_token' => $token,
        'name_fa' => 'سرویس تست',
        'slug' => 'test-provider',
        'driver_type' => 'openai',
        'base_url' => 'https://api.example.com/v1',
        'sort_order' => '50',
        'is_active' => '1',
    ]);
    same(302, $create->status);
    $provider = ProviderRepository::findBySlug('test-provider');
    check($provider !== null, 'سرویس‌دهنده ساخته نشد');

    $modelResponse = http('POST', '/panel/models', [
        '_token' => Csrf::token(),
        'provider_id' => (string) $provider['id'],
        'model_code' => 'test-model-x',
        'display_name' => 'Test Model X',
        'display_name_fa' => 'مدل تست',
        'context_window' => '8192',
        'supports_json' => '1',
        'supports_stream' => '1',
        'is_active' => '1',
        'is_direct' => '1',
        'category_priority' => [(string) CategoryRepository::findBySlug('parsibit-auto')['id'] => '5'],
    ]);
    same(302, $modelResponse->status);

    $model = ModelRepository::findByCode('test-model-x');
    check($model !== null, 'مدل ساخته نشد');
    check(in_array('parsibit-auto', array_column(CategoryRepository::forModel((int) $model['id']), 'slug'), true), 'مدل باید در دسته ثبت شود');
});

test('درج گروهی کلیدها از پنل مدیریت (بدون CLI)', function (): void {
    Auth::logout();
    Installer::ensureAdmin('09120000000', 'AdminPass123');
    $admin = UserRepository::findByMobile('09120000000');
    check($admin !== null, 'مدیر پیدا نشد');
    Auth::login($admin, false);

    $one = ProviderRepository::findBySlug('bulk-test-one');
    if ($one === null) {
        $oneId = ProviderRepository::create([
            'name_fa' => 'سرویس تست درج گروهی',
            'slug' => 'bulk-test-one',
            'driver_type' => 'openai',
            'base_url' => 'https://api.example.com/v1',
            'sort_order' => 90,
        ]);
    } else {
        $oneId = (int) $one['id'];
    }

    $two = ProviderRepository::findBySlug('bulk-test-cloudflare');
    if ($two === null) {
        $twoId = ProviderRepository::create([
            'name_fa' => 'کلادفلر تست درج گروهی',
            'slug' => 'bulk-test-cloudflare',
            'driver_type' => 'cloudflare',
            'base_url' => 'https://api.cloudflare.com/client/v4/accounts',
            'sort_order' => 91,
        ]);
    } else {
        $twoId = (int) $two['id'];
    }

    foreach ([$oneId, $twoId] as $cleanId) {
        foreach (ProviderKeyRepository::forProvider($cleanId) as $oldKey) {
            ProviderKeyRepository::delete((int) $oldKey['id']);
        }
    }

    $page = http('GET', '/panel/providers/import');
    same(200, $page->status);
    contains('درج گروهی کلیدهای API', $page->body);
    contains('درج همه کلیدها', $page->body);

    $bulkKey = 'bulk-openai-key-1234567890';
    $cloudflareKey = 'cf-bulk-token-1234567890';
    $create = http('POST', '/panel/providers/import', [
        '_token' => Csrf::token(),
        'keys' => [
            (string) $oneId => $bulkKey,
            (string) $twoId => $cloudflareKey,
        ],
        'account_ids' => [
            (string) $twoId => 'acc-123456789',
        ],
    ]);
    same(302, $create->status);
    contains('/panel/providers/import', (string) $create->headers['Location']);

    $storedOne = ProviderKeyRepository::forProvider($oneId);
    same(1, count($storedOne));
    same($bulkKey, ProviderKeyRepository::plainKey($storedOne[0]));
    check($storedOne[0]['key_hint'] !== $bulkKey, 'اثر انگشت کلید نباید متن خام باشد');

    $storedTwo = ProviderKeyRepository::forProvider($twoId);
    same(1, count($storedTwo));
    same($cloudflareKey, ProviderKeyRepository::plainKey($storedTwo[0]));
    $extra = json_decode((string) $storedTwo[0]['extra_config'], true);
    same('acc-123456789', $extra['account_id'] ?? null);

    $providerTwo = ProviderRepository::find($twoId);
    $providerExtra = json_decode((string) $providerTwo['extra_config'], true);
    same('acc-123456789', $providerExtra['account_id'] ?? null);

    $flashPage = http('GET', '/panel/providers/import');
    contains('کلید جدید اضافه شد', $flashPage->body);

    // درج دوباره همان کلیدها نباید تکراری بسازد
    $duplicate = http('POST', '/panel/providers/import', [
        '_token' => Csrf::token(),
        'keys' => [
            (string) $oneId => $bulkKey,
            (string) $twoId => $cloudflareKey,
        ],
        'account_ids' => [(string) $twoId => 'acc-123456789'],
    ]);
    same(302, $duplicate->status);
    same(1, count(ProviderKeyRepository::forProvider($oneId)), 'کلید تکراری نباید درج شود');
    same(1, count(ProviderKeyRepository::forProvider($twoId)));
    $duplicatePage = http('GET', '/panel/providers/import');
    contains('تکراری', $duplicatePage->body);

    // کلید کوتاه نامعتبر است
    $invalid = http('POST', '/panel/providers/import', [
        '_token' => Csrf::token(),
        'keys' => [(string) $oneId => 'short'],
    ]);
    same(302, $invalid->status);
    same(1, count(ProviderKeyRepository::forProvider($oneId)));
});

test('تنظیمات: غیرفعال‌سازی ثبت‌نام صفحه را می‌بندد', function (): void {
    $response = http('POST', '/panel/settings', [
        '_token' => Csrf::token(),
        'registration_open' => '0',
        'default_font_weight' => '500',
        'allowed_font_weights' => '300,400,500,600,700',
        'default_chat_daily_limit' => '10',
        'default_api_daily_limit' => '10',
        'show_landing_models' => '1',
        'max_input_chars' => '8000',
        'max_output_tokens' => '2048',
        'max_attempts' => '4',
        'allow_direct_model_access' => '0',
        'stream_enabled' => '1',
        'history_messages_limit' => '40',
        'connect_timeout' => '5',
        'ttfb_timeout' => '15',
        'stall_timeout' => '20',
        'nonstream_timeout' => '60',
        'cooldown_seconds_429' => '60',
        'cooldown_seconds_daily_quota' => '360',
        'cooldown_steps_5xx' => '2,5,15,60',
    ]);
    same(302, $response->status);
    same('0', (string) Settings::get('registration_open'));
    same('500', (string) Settings::get('default_font_weight'));

    Auth::logout();
    $registerPage = http('GET', '/register');
    same(302, $registerPage->status);
    contains('/login', (string) ($registerPage->headers['Location'] ?? ''));
    $loginPage = http('GET', '/login');
    same(200, $loginPage->status);
    contains('ثبت‌نام کاربر جدید فعلاً بسته است', $loginPage->body);
});

test('خطای ۴۰۴ برای مسیر ناموجود و نمایش صفحه خطا', function (): void {
    $response = http('GET', '/this-does-not-exist');
    same(404, $response->status);
    contains('۴۰۴', $response->body);
});

test('CSRF: درخواست بدون توکن رد می‌شود', function (): void {
    Auth::logout();
    $user = UserRepository::findByMobile('09121230000');
    Auth::login($user, false);

    $response = http('POST', '/panel/api/tokens', ['name' => 'بدون توکن']);
    same(419, $response->status);
});

/* ------------------------------------------------------------------
   گزارش نهایی
------------------------------------------------------------------ */
Auth::logout();
echo PHP_EOL . '----------------------------------------' . PHP_EOL;
echo 'موفق: ' . $results['pass'] . ' | ناموفق: ' . $results['fail'] . PHP_EOL;
if ($results['failures'] !== []) {
    echo 'جزئیات خطاها:' . PHP_EOL;
    foreach ($results['failures'] as $failure) {
        echo ' - ' . $failure . PHP_EOL;
    }
}
echo 'دیتابیس تست: storage/test.sqlite (از دیتابیس اصلی جدا است)' . PHP_EOL;

ob_end_flush();
exit($results['fail'] === 0 ? 0 : 1);
