<?php
/** @var string $content */
use App\Support\Auth;
use App\Support\View;

$user = Auth::user() ?? [];
$isAdmin = Auth::isAdmin();
$current = current_path();
$title = $pageTitle ?? 'پنل کاربری';

// وزن فونت در کل پنل ثابت و متوسط است.
$weight = 500;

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
    ['href' => '/panel/quota', 'label' => 'سهمیه و مصرف', 'icon' => 'chart'],
    ['href' => '/panel/logs', 'label' => 'لاگ درخواست‌ها', 'icon' => 'list'],
    ['href' => '/panel/users', 'label' => 'کاربران', 'icon' => 'users'],
    ['href' => '/panel/settings', 'label' => 'تنظیمات', 'icon' => 'settings'],
];

$displayName = trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
if ($displayName === '') {
    $displayName = 'کاربر';
}
$initial = mb_substr((string) ($user['first_name'] ?? 'ک'), 0, 1);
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
<body class="min-h-screen bg-gray-50 text-black antialiased">
<div class="lg:flex">
    <div id="sidebarBackdrop" class="fixed inset-0 z-30 hidden bg-gray-900/30 lg:hidden"></div>

    <aside id="sidebar"
           class="fixed inset-y-0 right-0 z-40 hidden w-64 overflow-y-auto border-l border-gray-100 bg-white lg:static lg:block">
        <div class="flex h-16 items-center justify-between border-b border-gray-100 px-5">
            <a href="<?= e(url('/panel')) ?>"><?= View::capture('components/logo') ?></a>
            <button type="button" class="rounded-lg p-2 text-black lg:hidden" data-sidebar-close aria-label="بستن منو">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="space-y-7 px-3 py-6">
            <nav class="space-y-1">
                <p class="px-3 pb-2 text-[11px] font-medium text-black">پنل کاربری</p>
                <?php foreach ($mainNav as $item): ?>
                    <a href="<?= e(url($item['href'])) ?>"
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition <?= $isActive($item['href']) ? 'bg-brand-50 font-medium text-brand-700' : 'text-black hover:bg-gray-50' ?>">
                        <?= View::capture('components/icon', ['name' => $item['icon'], 'size' => 18]) ?>
                        <?= e($item['label']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if ($isAdmin): ?>
                <nav class="space-y-1">
                    <p class="px-3 pb-2 text-[11px] font-medium text-black">مدیریت سامانه</p>
                    <?php foreach ($adminNav as $item): ?>
                        <a href="<?= e(url($item['href'])) ?>"
                           class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition <?= $isActive($item['href']) ? 'bg-brand-50 font-medium text-brand-700' : 'text-black hover:bg-gray-50' ?>">
                            <?= View::capture('components/icon', ['name' => $item['icon'], 'size' => 18]) ?>
                            <?= e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 border-b border-gray-100 bg-white/90 backdrop-blur">
            <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-2">
                    <button type="button" class="rounded-xl border border-gray-200 p-2 text-black lg:hidden" data-sidebar-open aria-label="منو">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </button>
                    <h1 class="truncate text-sm font-semibold text-black sm:text-base"><?= e($title) ?></h1>
                </div>

                <details class="pb-user-menu relative">
                    <summary class="flex cursor-pointer items-center gap-2 rounded-xl border border-gray-200 px-2.5 py-1.5 text-xs text-black transition hover:border-brand-300">
                        <span class="grid size-7 place-items-center rounded-full bg-brand-500 text-[11px] font-semibold text-white">
                            <?= e($initial) ?>
                        </span>
                        <span class="hidden max-w-32 truncate sm:inline"><?= e($displayName) ?></span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="absolute left-0 z-50 mt-2 w-44 overflow-hidden rounded-xl border border-gray-100 bg-white p-1.5 shadow-lg">
                        <a href="<?= e(url('/panel/profile')) ?>"
                           class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-black transition hover:bg-gray-50">
                            <?= View::capture('components/icon', ['name' => 'user', 'size' => 17]) ?>
                            پروفایل من
                        </a>
                        <form method="post" action="<?= e(url('/logout')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-black transition hover:bg-rose-50 hover:text-rose-600">
                                <?= View::capture('components/icon', ['name' => 'logout', 'size' => 17]) ?>
                                خروج از حساب
                            </button>
                        </form>
                    </div>
                </details>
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
