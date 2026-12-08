<?php
/**
 * پیشخوان کاربری
 * @var array<string, mixed> $currentUser
 * @var array{year:int, month:int, title:string, days:int, start_weekday:int, today:int} $calendar
 * @var string $todayLabel
 * @var string $planTitle
 * @var int|null $chatLimit @var int $chatUsed @var int|null $apiLimit @var int $apiUsed
 * @var array<int, array<string, mixed>> $recentLogs
 * @var array<int, array<string, mixed>> $usageDays
 * @var bool $isAdmin
 * @var array<string, int>|null $stats
 * @var array<int, array<string, mixed>>|null $providers
 * @var array<int, array<string, mixed>>|null $dailyCounts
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
?>
<div class="space-y-6">
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="pb-stat">
            <span class="pb-stat-label">سهمیه چت امروز</span>
            <span class="pb-stat-value">
                <?= $chatLimit === null ? 'نامحدود' : fa_digits((string) max(0, $chatLimit - $chatUsed)) ?>
                <?php if ($chatLimit !== null): ?>
                    <span class="text-xs font-normal text-gray-400">از <?= fa_digits((string) $chatLimit) ?></span>
                <?php endif; ?>
            </span>
            <span class="mt-1 text-[11px] text-gray-400">بازنشانی در نیمه‌شب تهران</span>
        </div>
        <div class="pb-stat">
            <span class="pb-stat-label">سهمیه API امروز</span>
            <span class="pb-stat-value">
                <?= $apiLimit === null ? 'نامحدود' : fa_digits((string) max(0, $apiLimit - $apiUsed)) ?>
                <?php if ($apiLimit !== null): ?>
                    <span class="text-xs font-normal text-gray-400">از <?= fa_digits((string) $apiLimit) ?></span>
                <?php endif; ?>
            </span>
            <span class="mt-1 text-[11px] text-gray-400">برای درخواست‌های /v1</span>
        </div>
        <div class="pb-stat">
            <span class="pb-stat-label">نوع طرح</span>
            <span class="pb-stat-value text-lg"><?= e($planTitle) ?></span>
            <span class="mt-1 text-[11px] text-gray-400">سمت: <?= e($isAdmin ? 'مدیر سیستم' : 'کاربر') ?></span>
        </div>
        <div class="pb-stat">
            <span class="pb-stat-label">ساعت تهران</span>
            <span class="pb-stat-value font-mono text-xl" dir="ltr" data-clock-time>--:--:--</span>
            <span class="mt-1 text-[11px] text-gray-400"><?= e($todayLabel) ?></span>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <section class="pb-card p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">
                        خوش آمدید، <?= e(trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''))) ?>
                    </h2>
                    <p class="mt-1 text-xs text-gray-500">
                        امروز <?= e(Jalali::today('l j F Y')) ?> — ساعت رسمی به وقت تهران
                    </p>
                </div>
                <a href="<?= e(url('/panel/chat')) ?>" class="pb-btn-soft text-xs">شروع چت</a>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-[auto_1fr] sm:items-center">
                <div class="rounded-2xl border border-gray-200 p-4">
                    <p class="mb-3 text-center text-xs font-medium text-gray-700"><?= e(str_replace((string) $calendar['year'], fa_digits((string) $calendar['year']), $calendar['title'])) ?></p>
                    <div class="grid grid-cols-7 gap-1 text-center text-[11px]">
                        <?php foreach (['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'] as $weekday): ?>
                            <span class="py-1 text-gray-400"><?= e($weekday) ?></span>
                        <?php endforeach; ?>
                        <?php for ($i = 0; $i < $calendar['start_weekday']; $i++): ?>
                            <span></span>
                        <?php endfor; ?>
                        <?php for ($day = 1; $day <= $calendar['days']; $day++): ?>
                            <span class="rounded-lg py-1.5 <?= $day === $calendar['today'] ? 'bg-brand-500 font-semibold text-white' : 'text-gray-600' ?>">
                                <?= fa_digits((string) $day) ?>
                            </span>
                        <?php endfor; ?>
                    </div>
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between text-xs text-gray-500">
                        <span>مصرف ۷ روز گذشته</span>
                        <span class="flex items-center gap-3">
                            <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-brand-500"></span> چت</span>
                            <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-brand-200"></span> API</span>
                        </span>
                    </div>
                    <div class="flex h-32 items-end justify-between gap-2 rounded-xl border border-gray-100 bg-gray-50/60 px-3 py-3">
                        <?php foreach ($usageDays as $day): ?>
                            <?php
                            $chat = (int) $day['chat'];
                            $api = (int) $day['api'];
                            $chatHeight = (int) round(($chat / $maxDaily) * 84);
                            $apiHeight = (int) round(($api / $maxDaily) * 84);
                            ?>
                            <div class="flex flex-1 flex-col items-center justify-end gap-1">
                                <div class="flex w-full items-end justify-center gap-0.5">
                                    <span class="w-2.5 rounded-t bg-brand-500" style="height: <?= max($chat > 0 ? 4 : 0, $chatHeight) ?>px"></span>
                                    <span class="w-2.5 rounded-t bg-brand-200" style="height: <?= max($api > 0 ? 4 : 0, $apiHeight) ?>px"></span>
                                </div>
                                <span class="text-[10px] text-gray-400">
                                    <?= e(Jalali::formatUtc($day['day'] . ' 12:00:00', 'j')) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="pb-card">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-gray-900">آخرین درخواست‌های من</h2>
                <a href="<?= e(url('/panel/api')) ?>" class="text-xs text-brand-600 hover:text-brand-700">توکن‌های API</a>
            </div>
            <?php if ($recentLogs === []): ?>
                <div class="px-5 py-10 text-center text-xs text-gray-500">هنوز درخواستی ثبت نشده است.</div>
            <?php else: ?>
                <ul class="divide-y divide-gray-100">
                    <?php foreach ($recentLogs as $log): ?>
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-xs text-gray-700" dir="ltr"><?= e((string) $log['model_code']) ?></p>
                                <p class="mt-1 text-[11px] text-gray-400">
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
                <h2 class="text-sm font-semibold text-gray-900">نمای کلی سامانه</h2>
                <span class="text-[11px] text-gray-400">به‌روزرسانی زنده از دیتابیس</span>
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
                    <div class="rounded-xl border border-gray-200 bg-white p-3.5">
                        <div class="flex items-center gap-2 text-gray-400">
                            <?= View::capture('components/icon', ['name' => $card['icon'], 'size' => 16]) ?>
                            <span class="text-[11px]"><?= e($card['label']) ?></span>
                        </div>
                        <p class="mt-2 text-lg font-semibold text-gray-900"><?= fa_digits((string) $card['value']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <div class="pb-card">
                <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-gray-900">وضعیت سرویس‌دهنده‌ها</h2>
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
                                <td class="font-medium text-gray-800"><?= e($provider['name_fa']) ?></td>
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
                    <h2 class="text-sm font-semibold text-gray-900">پرتکرارترین مدل‌ها (۷ روز)</h2>
                </div>
                <?php if (($topModels ?? []) === []): ?>
                    <div class="px-5 py-10 text-center text-xs text-gray-500">داده‌ای برای نمایش نیست.</div>
                <?php else: ?>
                    <ul class="divide-y divide-gray-100">
                        <?php foreach ($topModels as $item): ?>
                            <li class="flex items-center justify-between px-5 py-3 text-xs">
                                <span dir="ltr" class="truncate text-gray-600"><?= e((string) $item['model_code']) ?></span>
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-gray-600"><?= fa_digits((string) $item['total']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
