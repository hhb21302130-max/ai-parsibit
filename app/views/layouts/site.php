<?php
/** @var string $content */
use App\Support\Auth;
use App\Support\Jalali;
use App\Support\View;

$user = Auth::user();
$weight = (int) ($user['font_weight'] ?? setting('default_font_weight', 400));
$title = $pageTitle ?? (string) config('app.name');
$description = 'API رایگان هوش مصنوعی پارسی بیت؛ دسترسی به بهترین مدل‌های هوش مصنوعی جهان با یک کلید و خروجی استاندارد OpenAI.';
$path = current_path();
?>
<!doctype html>
<html lang="fa" dir="rtl" style="--app-font-weight: <?= $weight ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta name="theme-color" content="#008efa">
    <meta name="csrf-token" content="<?= e(\App\Support\Csrf::token()) ?>">
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preload" href="<?= e(asset('fonts/vazirmatn-arabic.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(versioned_asset('css/app.css')) ?>">
</head>
<body class="min-h-screen bg-white text-gray-900 antialiased">
<header class="sticky top-0 z-40 border-b border-gray-200/80 bg-white/90 backdrop-blur">
    <div class="pb-container flex h-16 items-center justify-between gap-3">
        <a href="<?= e(url('/')) ?>" class="flex items-center" aria-label="پارسی بیت">
            <?= View::capture('components/logo') ?>
        </a>

        <nav class="hidden items-center gap-1 text-sm text-gray-600 md:flex">
            <a class="rounded-lg px-3 py-2 transition hover:bg-gray-100 hover:text-gray-900" href="<?= e(url('/#models')) ?>">مدل‌ها</a>
            <a class="rounded-lg px-3 py-2 transition hover:bg-gray-100 hover:text-gray-900" href="<?= e(url('/#why')) ?>">چرا ما</a>
            <a class="rounded-lg px-3 py-2 transition hover:bg-gray-100 hover:text-gray-900" href="<?= e(url('/#pricing')) ?>">قیمت‌ها</a>
            <a class="rounded-lg px-3 py-2 transition hover:bg-gray-100 hover:text-gray-900" href="<?= e(url('/#about')) ?>">درباره ما</a>
        </nav>

        <div class="flex items-center gap-2">
            <?php if ($user !== null): ?>
                <a href="<?= e(url('/panel')) ?>" class="pb-btn-primary !py-2">پنل کاربری</a>
            <?php else: ?>
                <a href="<?= e(url('/login')) ?>" class="hidden rounded-xl px-3 py-2 text-sm text-gray-700 transition hover:bg-gray-100 sm:inline-flex">ورود</a>
                <a href="<?= e(url('/register')) ?>" class="pb-btn-primary !py-2">ورود و ثبت‌نام</a>
            <?php endif; ?>
            <button type="button" id="mobileMenuBtn" class="rounded-xl border border-gray-200 p-2 text-gray-600 md:hidden" aria-label="منو">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>

    <div id="mobileMenu" class="hidden border-t border-gray-100 bg-white md:hidden">
        <nav class="pb-container flex flex-col gap-1 py-3 text-sm text-gray-700">
            <a class="rounded-lg px-3 py-2 hover:bg-gray-100" href="<?= e(url('/#models')) ?>" data-menu-link>مدل‌ها</a>
            <a class="rounded-lg px-3 py-2 hover:bg-gray-100" href="<?= e(url('/#why')) ?>" data-menu-link>چرا ما</a>
            <a class="rounded-lg px-3 py-2 hover:bg-gray-100" href="<?= e(url('/#pricing')) ?>" data-menu-link>قیمت‌ها</a>
            <a class="rounded-lg px-3 py-2 hover:bg-gray-100" href="<?= e(url('/#about')) ?>" data-menu-link>درباره ما</a>
            <?php if ($user === null): ?>
                <a class="rounded-lg px-3 py-2 text-brand-600 hover:bg-brand-50" href="<?= e(url('/login')) ?>">ورود به حساب</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main>
    <?= $content ?>
</main>

<footer class="mt-8 border-t border-gray-200 bg-gray-50">
    <div class="pb-container grid gap-8 py-10 sm:grid-cols-2 lg:grid-cols-4">
        <div class="space-y-3">
            <?= View::capture('components/logo') ?>
            <p class="text-sm leading-7 text-gray-500">
                زیرساخت یکپارچه دسترسی به مدل‌های هوش مصنوعی با کلید واحد و خروجی استاندارد OpenAI.
            </p>
        </div>
        <div>
            <h3 class="mb-3 text-sm font-semibold text-gray-900">دسترسی سریع</h3>
            <ul class="space-y-2 text-sm text-gray-500">
                <li><a class="pb-link" href="<?= e(url('/#models')) ?>">مدل‌ها و سرویس‌دهنده‌ها</a></li>
                <li><a class="pb-link" href="<?= e(url('/#pricing')) ?>">تعرفه‌ها</a></li>
                <li><a class="pb-link" href="<?= e(url('/panel/api')) ?>">مستندات API</a></li>
            </ul>
        </div>
        <div>
            <h3 class="mb-3 text-sm font-semibold text-gray-900">حساب کاربری</h3>
            <ul class="space-y-2 text-sm text-gray-500">
                <li><a class="pb-link" href="<?= e(url('/login')) ?>">ورود</a></li>
                <li><a class="pb-link" href="<?= e(url('/register')) ?>">ثبت‌نام</a></li>
                <li><a class="pb-link" href="<?= e(url('/panel')) ?>">پیشخوان</a></li>
            </ul>
        </div>
        <div>
            <h3 class="mb-3 text-sm font-semibold text-gray-900">تماس با ما</h3>
            <ul class="space-y-2 text-sm text-gray-500">
                <li>ایمیل: <?= e((string) config('app.support_email')) ?></li>
                <li>تلفن: <?= fa_digits((string) config('app.support_mobile')) ?></li>
                <li class="text-xs text-gray-400">امروز: <?= e(Jalali::today('l j F Y')) ?></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-gray-200 py-4">
        <div class="pb-container flex flex-col items-center justify-between gap-2 text-xs text-gray-500 sm:flex-row">
            <p>© <?= fa_digits((string) Jalali::currentYear()) ?> پارسی بیت — تمامی حقوق محفوظ است.</p>
            <p>تمام تاریخ‌ها شمسی و ساعت‌ها به وقت تهران است.</p>
        </div>
    </div>
</footer>

<?= View::capture('components/flashes') ?>
<script src="<?= e(versioned_asset('js/flyonui.js')) ?>" defer></script>
<script src="<?= e(versioned_asset('js/app.js')) ?>" defer></script>
</body>
</html>
