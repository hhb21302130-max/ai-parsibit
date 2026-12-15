<?php
/**
 * پیشخوان کاربری
 * @var array<string, mixed> $currentUser
 * @var string $planTitle
 * @var int|null $chatLimit @var int $chatUsed @var int|null $apiLimit @var int $apiUsed
 * @var array<int, array<string, mixed>> $recentLogs
 * @var array<int, array<string, mixed>> $usageDays
 * @var bool $isAdmin
 * @var array<string, int>|null $stats
 * @var array<int, array<string, mixed>>|null $providers
 * @var array<int, array<string, mixed>>|null $topModels
 */
use App\Support\Jalali;
use App\Support\View;

$user = $currentUser ?? [];
$chatLimit = $chatLimit ?? null;
$apiLimit = $apiLimit ?? null;
$maxDaily = 1;
foreach ($usageDays as $day) {
    $maxDaily = max($maxDaily, (int) $day['chat'] + (int) $day['api']);
}

$healthLabel = ['healthy' => 'سالم', 'cooldown' => 'در استراحت', 'disabled' => 'غیرفعال'];
$healthClass = [
    'healthy' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'cooldown' => 'bg-amber-50 text-amber-700 border-amber-200',
    'disabled' => 'bg-rose-50 text-rose-700 border-rose-200',
];
$fullName = trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
?>
<div class="space-y-6">
    <section class="overflow-hidden rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-sky-50 to-emerald-50 p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-6">
            <div class="min-w-0">
                <p class="text-xs font-medium text-brand-700">خوش آمدید</p>
                <h1 class="mt-1 text-xl font-bold text-black sm:text-2xl">
                    سلام، <?= e($fullName !== '' ? $fullName : 'دوست عزیز') ?> 👋
                </h1>
                <p class="mt-2 max-w-xl text-sm leading-7 text-black">
                    از اینجا گفتگو کن، کلید API بساز و مصرف خودت را ببین.
                </p>
                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="<?= e(url('/panel/chat')) ?>" class="pb-btn-primary text-xs">
                        <?= View::capture('components/icon', ['name' => 'chat', 'size' => 16]) ?>
                        شروع چت
                    </a>
                    <a href="<?= e(url('/panel/api')) ?>" class="pb-btn-soft text-xs">
                        <?= View::capture('components/icon', ['name' => 'key', 'size' => 16]) ?>
                        کلیدهای API
                    </a>
                </div>
            </div>
            <span class="hidden size-24 place-items-center rounded-3xl bg-white/70 text-brand-500 shadow-sm sm:grid">
                <?= View::capture('components/icon', ['name' => 'bolt', 'size' => 44]) ?>
            </span>
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-sky-100 bg-gradient-to-br from-sky-50 to-white p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs text-black">سهمیه چت امروز</span>
                <span class="grid size-8 place-items-center rounded-lg bg-sky-100 text-sky-600"><?= View::capture('components/icon', ['name' => 'chat', 'size' => 16]) ?></span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-black">
                <?= $chatLimit === null ? 'نامحدود' : fa_digits((string) max(0, $chatLimit - $chatUsed)) ?>
            </p>
            <p class="mt-1 text-[11px] text-black"><?= $chatLimit === null ? 'بدون محدودیت' : 'از ' . fa_digits((string) $chatLimit) . ' پیام' ?></p>
        </div>

        <div class="rounded-2xl border border-violet-100 bg-gradient-to-br from-violet-50 to-white p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs text-black">سهمیه API امروز</span>
                <span class="grid size-8 place-items-center rounded-lg bg-violet-100 text-violet-600"><?= View::capture('components/icon', ['name' => 'key', 'size' => 16]) ?></span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-black">
                <?= $apiLimit === null ? 'نامحدود' : fa_digits((string) max(0, $apiLimit - $apiUsed)) ?>
            </p>
            <p class="mt-1 text-[11px] text-black"><?= $apiLimit === null ? 'بدون محدودیت' : 'از ' . fa_digits((string) $apiLimit) . ' درخواست' ?></p>
        </div>

        <div class="rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs text-black">طرح فعلی</span>
                <span class="grid size-8 place-items-center rounded-lg bg-amber-100 text-amber-600"><?= View::capture('components/icon', ['name' => 'bolt', 'size' => 16]) ?></span>
            </div>
            <p class="mt-3 text-lg font-semibold text-black"><?= e($planTitle) ?></p>
            <p class="mt-1 text-[11px] text-black">اشتراک حساب شما</p>
        </div>

        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs text-black">نقش حساب</span>
                <span class="grid size-8 place-items-center rounded-lg bg-emerald-100 text-emerald-600"><?= View::capture('components/icon', ['name' => 'user', 'size' => 16]) ?></span>
            </div>
            <p class="mt-3 text-lg font-semibold text-black"><?= e($isAdmin ? 'مدیر سیستم' : 'کاربر') ?></p>
            <p class="mt-1 text-[11px] text-black">دسترسی شما به پنل</p>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <section class="pb-card p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-black">مصرف ۷ روز گذشته</h2>
                    <p class="mt-1 text-xs text-black">تعداد پیام‌های چت و درخواست‌های API</p>
                </div>
                <div class="flex items-center gap-3 text-[11px] text-black">
                    <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-brand-500"></span> چت</span>
                    <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-brand-200"></span> API</span>
                </div>
            </div>

            <div class="mt-5 flex h-40 items-end justify-between gap-2 rounded-2xl border border-gray-100 bg-gradient-to-b from-gray-50 to-white px-3 py-3">
                <?php foreach ($usageDays as $day): ?>
                    <?php
                    $chat = (int) $day['chat'];
                    $api = (int) $day['api'];
                    $chatHeight = (int) round(($chat / $maxDaily) * 100);
                    $apiHeight = (int) round(($api / $maxDaily) * 100);
                    ?>
                    <div class="flex flex-1 flex-col items-center justify-end gap-1">
                        <div class="flex w-full items-end justify-center gap-0.5">
                            <span class="w-2.5 rounded-t-full bg-brand-500" style="height: <?= max($chat > 0 ? 4 : 0, $chatHeight) ?>px"></span>
                            <span class="w-2.5 rounded-t-full bg-brand-200" style="height: <?= max($api > 0 ? 4 : 0, $apiHeight) ?>px"></span>
                        </div>
                        <span class="text-[10px] text-black">
                            <?= e(Jalali::formatUtc($day['day'] . ' 12:00:00', 'j')) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="pb-card">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-black">آخرین درخواست‌های من</h2>
                <a href="<?= e(url('/panel/api')) ?>" class="text-xs text-brand-600 hover:text-brand-700">کلیدهای API</a>
            </div>
            <?php if ($recentLogs === []): ?>
                <div class="px-5 py-10 text-center text-xs text-black">هنوز درخواستی ثبت نشده است.</div>
            <?php else: ?>
                <ul class="divide-y divide-gray-100">
                    <?php foreach ($recentLogs as $log): ?>
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-xs text-black" dir="ltr"><?= e((string) $log['model_code']) ?></p>
                                <p class="mt-1 text-[11px] text-black">
                                    <?= e(jdatetime((string) $log['created_at'])) ?>
                                    · <?= $log['source'] === 'chat' ? 'چت' : 'API' ?>
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full border px-2 py-0.5 text-[10px] <?= $log['status'] === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' ?>">
                                <?= $log['status'] === 'success' ? 'موفق' : 'خطا' ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <?php if ($isAdmin && isset($stats)): ?>
        <section>
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-black">نمای کلی سامانه</h2>
                <span class="text-[11px] text-black">به‌روزرسانی زنده از دیتابیس</span>
            </div>
            <div class="grid gap-3 sm:grid-cols-3 xl:grid-cols-6">
                <?php foreach ([
                    ['label' => 'کاربران', 'value' => $stats['users'], 'icon' => 'users', 'tone' => 'border-sky-100 bg-sky-50 text-sky-600'],
                    ['label' => 'سرویس‌دهنده سالم', 'value' => $stats['healthy_providers'] . ' / ' . $stats['providers'], 'icon' => 'server', 'tone' => 'border-emerald-100 bg-emerald-50 text-emerald-600'],
                    ['label' => 'کلیدهای API', 'value' => $stats['keys'], 'icon' => 'key', 'tone' => 'border-violet-100 bg-violet-50 text-violet-600'],
                    ['label' => 'مدل سالم', 'value' => $stats['healthy_models'] . ' / ' . $stats['models'], 'icon' => 'cpu', 'tone' => 'border-amber-100 bg-amber-50 text-amber-600'],
                    ['label' => 'درخواست امروز', 'value' => $stats['requests_today'], 'icon' => 'chart', 'tone' => 'border-brand-100 bg-brand-50 text-brand-600'],
                    ['label' => 'خطای امروز', 'value' => $stats['errors_today'], 'icon' => 'warning', 'tone' => 'border-rose-100 bg-rose-50 text-rose-600'],
                ] as $card): ?>
                    <div class="rounded-2xl border <?= e($card['tone']) ?> p-4">
                        <div class="flex items-center gap-2">
                            <span class="grid size-8 place-items-center rounded-lg bg-white/80"><?= View::capture('components/icon', ['name' => $card['icon'], 'size' => 16]) ?></span>
                            <span class="text-[11px] text-black"><?= e($card['label']) ?></span>
                        </div>
                        <p class="mt-3 text-lg font-semibold text-black"><?= fa_digits((string) $card['value']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <div class="pb-card">
                <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-black">وضعیت سرویس‌دهنده‌ها</h2>
                    <a href="<?= e(url('/panel/providers')) ?>" class="text-xs text-brand-600 hover:text-brand-700">مدیریت</a>
                </div>
                <div class="pb-scroll-x">
                    <table class="pb-table">
                        <thead>
                        <tr>
                            <th>سرویس‌دهنده</th>
                            <th>وضعیت</th>
                            <th>کلیدها</th>
                            <th>مدل‌ها</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach (($providers ?? []) as $provider): ?>
                            <tr>
                                <td class="font-medium text-black"><?= e($provider['name_fa']) ?></td>
                                <td>
                                    <?php $health = (string) $provider['health_status']; ?>
                                    <span class="rounded-full border px-2 py-0.5 text-[10px] <?= $healthClass[$health] ?? $healthClass['healthy'] ?>">
                                        <?= e($healthLabel[$health] ?? $health) ?>
                                    </span>
                                </td>
                                <td><?= fa_digits((string) $provider['keys_count']) ?></td>
                                <td><?= fa_digits((string) $provider['models_count']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pb-card">
                <div class="border-b border-gray-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-black">پرتکرارترین مدل‌ها (۷ روز)</h2>
                </div>
                <?php if (($topModels ?? []) === []): ?>
                    <div class="px-5 py-10 text-center text-xs text-black">داده‌ای برای نمایش نیست.</div>
                <?php else: ?>
                    <ul class="divide-y divide-gray-100">
                        <?php foreach ($topModels as $item): ?>
                            <li class="flex items-center justify-between px-5 py-3 text-xs">
                                <span dir="ltr" class="truncate text-black"><?= e((string) $item['model_code']) ?></span>
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-black"><?= fa_digits((string) $item['total']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
