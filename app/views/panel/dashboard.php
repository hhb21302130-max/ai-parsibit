<?php
/**
 * پیشخوان کاربری — طرح رسمی، ساده و بدون رنگ‌های تزئینی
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

$chatLimit = $chatLimit ?? null;
$apiLimit = $apiLimit ?? null;
$maxDaily = 1;
foreach ($usageDays as $day) {
    $maxDaily = max($maxDaily, (int) $day['chat'] + (int) $day['api']);
}

$healthLabel = ['healthy' => 'سالم', 'cooldown' => 'در استراحت', 'disabled' => 'غیرفعال'];
$healthDot = [
    'healthy' => 'bg-emerald-500',
    'cooldown' => 'bg-amber-500',
    'disabled' => 'bg-rose-500',
];
$chartHeight = 120;
?>
<div class="space-y-6">
    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="pb-card p-4">
            <div class="flex items-center justify-between gap-2">
                <span class="pb-stat-label">سهمیه چت امروز</span>
                <span class="grid size-8 place-items-center rounded-lg bg-gray-50 text-black"><?= View::capture('components/icon', ['name' => 'chat', 'size' => 16]) ?></span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-black">
                <?= $chatLimit === null ? 'نامحدود' : fa_digits((string) max(0, $chatLimit - $chatUsed)) ?>
            </p>
            <p class="mt-1 text-[11px] text-black"><?= $chatLimit === null ? 'بدون محدودیت' : 'از ' . fa_digits((string) $chatLimit) . ' پیام' ?></p>
        </div>

        <div class="pb-card p-4">
            <div class="flex items-center justify-between gap-2">
                <span class="pb-stat-label">سهمیه API امروز</span>
                <span class="grid size-8 place-items-center rounded-lg bg-gray-50 text-black"><?= View::capture('components/icon', ['name' => 'key', 'size' => 16]) ?></span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-black">
                <?= $apiLimit === null ? 'نامحدود' : fa_digits((string) max(0, $apiLimit - $apiUsed)) ?>
            </p>
            <p class="mt-1 text-[11px] text-black"><?= $apiLimit === null ? 'بدون محدودیت' : 'از ' . fa_digits((string) $apiLimit) . ' درخواست' ?></p>
        </div>

        <div class="pb-card p-4">
            <div class="flex items-center justify-between gap-2">
                <span class="pb-stat-label">طرح فعلی</span>
                <span class="grid size-8 place-items-center rounded-lg bg-gray-50 text-black"><?= View::capture('components/icon', ['name' => 'bolt', 'size' => 16]) ?></span>
            </div>
            <p class="mt-3 text-lg font-semibold text-black"><?= e($planTitle) ?></p>
            <p class="mt-1 text-[11px] text-black">اشتراک حساب شما</p>
        </div>

        <div class="pb-card p-4">
            <div class="flex items-center justify-between gap-2">
                <span class="pb-stat-label">نقش حساب</span>
                <span class="grid size-8 place-items-center rounded-lg bg-gray-50 text-black"><?= View::capture('components/icon', ['name' => 'user', 'size' => 16]) ?></span>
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
                    <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-gray-300"></span> API</span>
                </div>
            </div>

            <div class="mt-5 flex items-end justify-between gap-3 border-b border-gray-100 pb-2">
                <?php foreach ($usageDays as $day): ?>
                    <?php
                    $chat = (int) $day['chat'];
                    $api = (int) $day['api'];
                    $chatHeight = $maxDaily > 0 ? (int) round(($chat / $maxDaily) * $chartHeight) : 0;
                    $apiHeight = $maxDaily > 0 ? (int) round(($api / $maxDaily) * $chartHeight) : 0;
                    ?>
                    <div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-2"
                         data-usage-day="<?= e($day['day']) ?>" data-chat="<?= $chat ?>" data-api="<?= $api ?>">
                        <div class="flex w-full items-end justify-center gap-1" style="height: <?= $chartHeight ?>px">
                            <span class="w-2.5 rounded-t bg-brand-500" title="چت: <?= fa_digits((string) $chat) ?>"
                                  style="height: <?= max($chat > 0 ? 4 : 0, $chatHeight) ?>px"></span>
                            <span class="w-2.5 rounded-t bg-gray-300" title="API: <?= fa_digits((string) $api) ?>"
                                  style="height: <?= max($api > 0 ? 4 : 0, $apiHeight) ?>px"></span>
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
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full border border-gray-200 bg-white px-2 py-0.5 text-[10px] text-black">
                                <span class="size-1.5 rounded-full <?= $log['status'] === 'success' ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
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
                    ['label' => 'کاربران', 'value' => $stats['users'], 'icon' => 'users'],
                    ['label' => 'سرویس‌دهنده سالم', 'value' => $stats['healthy_providers'] . ' / ' . $stats['providers'], 'icon' => 'server'],
                    ['label' => 'کلیدهای API', 'value' => $stats['keys'], 'icon' => 'key'],
                    ['label' => 'مدل سالم', 'value' => $stats['healthy_models'] . ' / ' . $stats['models'], 'icon' => 'cpu'],
                    ['label' => 'درخواست امروز', 'value' => $stats['requests_today'], 'icon' => 'chart'],
                    ['label' => 'خطای امروز', 'value' => $stats['errors_today'], 'icon' => 'warning'],
                ] as $card): ?>
                    <div class="pb-card p-4">
                        <div class="flex items-center gap-2">
                            <span class="grid size-8 place-items-center rounded-lg bg-gray-50 text-black"><?= View::capture('components/icon', ['name' => $card['icon'], 'size' => 16]) ?></span>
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
                                    <span class="inline-flex items-center gap-1 rounded-full border border-gray-200 bg-white px-2 py-0.5 text-[10px] text-black">
                                        <span class="size-1.5 rounded-full <?= $healthDot[$health] ?? $healthDot['healthy'] ?>"></span>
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
