<?php
/** @var string $content */
use App\Services\QuotaService;
use App\Support\Auth;
use App\Support\Jalali;
use App\Support\View;

$user = Auth::user() ?? [];
$isAdmin = Auth::isAdmin();
$weight = (int) ($user['font_weight'] ?? setting('default_font_weight', 400));
$current = current_path();
$title = $pageTitle ?? 'پنل کاربری';

$isActive = static function (string $path) use ($current): bool {
    if ($path === '/panel') {
        return $current === '/panel';
    }
    return str_starts_with($current, $path);
};

$mainNav = [
    ['href' => '/panel', 'label' => 'پیشخوان', 'icon' => 'dashboard'],
    ['href' => '/panel/chat', 'label' => 'چت هوش مصنوعی', 'icon' => 'chat'],
    ['href' => '/panel/api', 'label' => 'API من', 'icon' => 'key'],
];

$adminNav = [
    ['href' => '/panel/providers', 'label' => 'لیست سایت‌ها', 'icon' => 'server'],
    ['href' => '/panel/models', 'label' => 'لیست مدل‌ها', 'icon' => 'cpu'],
    ['href' => '/panel/categories', 'label' => 'دسته‌ها', 'icon' => 'layers'],
    ['href' => '/panel/logs', 'label' => 'لاگ درخواست‌ها', 'icon' => 'list'],
    ['href' => '/panel/users', 'label' => 'کاربران', 'icon' => 'users'],
    ['href' => '/panel/settings', 'label' => 'تنظیمات', 'icon' => 'settings'],
];

$chatRemaining = QuotaService::remainingFor($user, QuotaService::KIND_CHAT);
$apiRemaining = QuotaService::remainingFor($user, QuotaService::KIND_API);
$planTitle = (string) (config('app.plans.' . ($user['plan'] ?? 'free') . '.panel_title') ?? config('app.plans.' . ($user['plan'] ?? 'free') . '.title') ?? 'ساده');
?>
<!doctype html>
<html lang="fa" dir="rtl" style="--app-font-weight: <?= $weight ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e((string) config('app.brand')) ?></title>
    <meta name="theme-color" content="#008efa">
    <meta name="csrf-token" content="<?= e(\App\Support\Csrf::token()) ?>">
    <meta name="robots" content="noindex">
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preload" href="<?= e(asset('fonts/vazirmatn-arabic.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(versioned_asset('css/app.css')) ?>">
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased">
<div class="lg:flex">
    <div id="sidebarBackdrop" class="fixed inset-0 z-30 hidden bg-gray-900/30 lg:hidden"></div>

    <aside id="sidebar"
           class="fixed inset-y-0 right-0 z-40 hidden w-72 overflow-y-auto border-l border-gray-200 bg-white lg:static lg:block">
        <div class="flex h-16 items-center justify-between border-b border-gray-100 px-5">
            <a href="<?= e(url('/panel')) ?>"><?= View::capture('components/logo') ?></a>
            <button type="button" class="rounded-lg p-2 text-gray-500 lg:hidden" data-sidebar-close aria-label="بستن منو">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="space-y-6 px-4 py-5">
            <div class="rounded-2xl bg-gradient-to-l from-brand-50 to-white p-4">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 place-items-center rounded-full bg-brand-500 text-sm font-semibold text-white">
                        <?= e(mb_substr((string) ($user['first_name'] ?? 'ک'), 0, 1)) ?>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-gray-900"><?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?></p>
                        <p class="mt-0.5 text-xs text-gray-500"><?= e($isAdmin ? 'مدیر سیستم' : 'کاربر') ?> · طرح <?= e($planTitle) ?></p>
                    </div>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 text-center">
                    <div class="rounded-xl bg-white/80 px-2 py-2">
                        <p class="text-[11px] text-gray-500">سهمیه چت</p>
                        <p class="mt-0.5 text-sm font-semibold text-gray-900"><?= $chatRemaining === null ? 'نامحدود' : fa_digits((string) $chatRemaining) ?></p>
                    </div>
                    <div class="rounded-xl bg-white/80 px-2 py-2">
                        <p class="text-[11px] text-gray-500">سهمیه API</p>
                        <p class="mt-0.5 text-sm font-semibold text-gray-900"><?= $apiRemaining === null ? 'نامحدود' : fa_digits((string) $apiRemaining) ?></p>
                    </div>
                </div>
            </div>

            <nav class="space-y-1">
                <p class="px-2 pb-1 text-[11px] font-medium text-gray-400">پنل کاربری</p>
                <?php foreach ($mainNav as $item): ?>
                    <a href="<?= e(url($item['href'])) ?>"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm transition <?= $isActive($item['href']) ? 'bg-brand-50 font-medium text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' ?>">
                        <?= View::capture('components/icon', ['name' => $item['icon'], 'size' => 18]) ?>
                        <?= e($item['label']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if ($isAdmin): ?>
                <nav class="space-y-1">
                    <p class="px-2 pb-1 text-[11px] font-medium text-gray-400">مدیریت سامانه</p>
                    <?php foreach ($adminNav as $item): ?>
                        <a href="<?= e(url($item['href'])) ?>"
                           class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm transition <?= $isActive($item['href']) ? 'bg-brand-50 font-medium text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' ?>">
                            <?= View::capture('components/icon', ['name' => $item['icon'], 'size' => 18]) ?>
                            <?= e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </div>

        <div class="border-t border-gray-100 px-4 py-4">
            <a href="<?= e(url('/panel/profile')) ?>"
               class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm transition <?= $isActive('/panel/profile') ? 'bg-brand-50 font-medium text-brand-700' : 'text-gray-600 hover:bg-gray-50' ?>">
                <?= View::capture('components/icon', ['name' => 'user', 'size' => 18]) ?>
                پروفایل من
            </a>
            <form method="post" action="<?= e(url('/logout')) ?>" class="mt-1">
                <?= csrf_field() ?>
                <button type="submit" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm text-gray-600 transition hover:bg-rose-50 hover:text-rose-600">
                    <?= View::capture('components/icon', ['name' => 'logout', 'size' => 18]) ?>
                    خروج از حساب
                </button>
            </form>
            <p class="mt-3 px-3 text-[11px] text-gray-400">نسخه ۱.۰ · <?= e(Jalali::today('j F Y')) ?></p>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white/90 backdrop-blur">
            <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-2">
                    <button type="button" class="rounded-xl border border-gray-200 p-2 text-gray-600 lg:hidden" data-sidebar-open aria-label="منو">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-semibold text-gray-900 sm:text-base"><?= e($title) ?></h1>
                        <p class="truncate text-[11px] text-gray-400"><?= e(Jalali::today('l j F Y')) ?> · ساعت تهران</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="<?= e(url('/')) ?>" class="hidden rounded-xl border border-gray-200 px-3 py-2 text-xs text-gray-600 transition hover:border-brand-300 hover:text-brand-600 sm:inline-flex">سایت اصلی</a>
                    <span class="hidden items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1.5 text-xs text-gray-600 sm:inline-flex" id="pb-clock" data-clock>
                        <span class="size-1.5 rounded-full bg-emerald-500"></span>
                        <span data-clock-time>--:--</span>
                    </span>
                    <a href="<?= e(url('/panel/profile')) ?>" class="flex items-center gap-2 rounded-xl border border-gray-200 px-2.5 py-1.5 text-xs text-gray-700 transition hover:border-brand-300">
                        <span class="grid size-7 place-items-center rounded-full bg-brand-500 text-[11px] font-semibold text-white">
                            <?= e(mb_substr((string) ($user['first_name'] ?? 'ک'), 0, 1)) ?>
                        </span>
                        <span class="hidden max-w-24 truncate sm:inline"><?= e((string) ($user['first_name'] ?? '')) ?></span>
                    </a>
                </div>
            </div>
        </header>

        <main class="px-4 py-5 sm:px-6 sm:py-6 lg:px-8">
            <?= $content ?>
        </main>
    </div>
</div>

<?= View::capture('components/flashes') ?>
<script src="<?= e(versioned_asset('js/flyonui.js')) ?>" defer></script>
<script src="<?= e(versioned_asset('js/app.js')) ?>" defer></script>
</body>
</html>
