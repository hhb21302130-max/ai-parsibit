<?php
/**
 * سهمیه و مصرف سرویس‌های رایگان
 * @var array<int, array{provider:array<string,mixed>, models:array<int,array{model:array<string,mixed>, quota:array<string,mixed>}>}> $cards
 * @var array<int, array<string, mixed>> $quotaMap
 * @var string $checkedAt
 */
use App\Support\View;

$readClass = [
    'good' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
    'warn' => 'border-amber-200 bg-amber-50 text-amber-700',
    'muted' => 'border-gray-200 bg-gray-50 text-black',
];
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black">سهمیه و مصرف</h1>
            <p class="mt-1 text-xs leading-6 text-black">
                هر سرویس رایگان تقریباً چند پیام می‌دهد، کِی سهمیه‌اش نو می‌شود و چقدر از آن را از پارسی‌بیت مصرف کرده‌ای.
            </p>
        </div>
        <a href="<?= e(url('/panel/models')) ?>" class="pb-btn-ghost !py-2 text-xs">لیست مدل‌ها</a>
    </div>

    <section class="rounded-2xl border border-sky-100 bg-sky-50/60 p-4 text-[11px] leading-6 text-black">
        <p>
            <span class="font-semibold">عددها تقریبی‌اند.</span>
            تخمین پیام‌ها با یک پیام معمولی حدود ۱٬۵۰۰ توکن (۱٬۰۰۰ ورودی + ۵۰۰ خروجی) حساب شده است؛ پیام کوتاه‌تر یعنی ظرفیت بیشتر و پیام بلندتر یعنی ظرفیت کمتر.
        </p>
        <p class="mt-1">
            «مصرف محلی» فقط درخواست‌هایی است که از پارسی‌بیت رد شده‌اند. اگر همان کلید را جای دیگری هم استفاده کنی، اینجا دیده نمی‌شود.
            هیچ‌کدام از این سرویس‌ها API کامل مصرف نمی‌دهند؛ گراک در هر پاسخ عدد باقی‌مانده را می‌دهد، بقیه عدد دقیق را فقط در داشبوردشان نشان می‌دهند.
        </p>
    </section>

    <?php if ($cards === []): ?>
        <div class="pb-card p-8 text-center text-sm text-black">
            هنوز مدل فعالی برای نمایش سهمیه وجود ندارد.
        </div>
    <?php else: ?>
        <section class="grid gap-4 xl:grid-cols-2">
            <?php foreach ($cards as $card): ?>
                <?php
                $provider = $card['provider'];
                $percent = max(0, min(100, (int) ($provider['percent'] ?? 0)));
                $barClass = $percent >= 90 ? 'bg-rose-500' : ($percent >= 70 ? 'bg-amber-500' : 'bg-brand-500');
                ?>
                <article class="pb-card flex flex-col overflow-hidden">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 px-5 py-4">
                        <div class="min-w-0">
                            <h2 class="text-sm font-semibold text-black"><?= e($provider['name']) ?></h2>
                            <p class="mt-1 text-[11px] text-black"><?= fa_number((int) $provider['model_count']) ?> مدل فعال</p>
                        </div>
                        <span class="max-w-56 rounded-full border px-2 py-1 text-[10px] leading-4 <?= $readClass[$provider['read_tone']] ?? $readClass['muted'] ?>">
                            <?= e($provider['read_label']) ?>
                        </span>
                    </div>

                    <div class="grid gap-2 px-5 pt-4 sm:grid-cols-2">
                        <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-3">
                            <p class="text-[10px] text-black">سهمیه رایگان</p>
                            <p class="mt-1 text-xs font-semibold text-black"><?= e($provider['plan_label']) ?></p>
                        </div>
                        <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-3">
                            <p class="text-[10px] text-black">کِی ریست می‌شود؟</p>
                            <p class="mt-1 text-xs font-semibold text-black"><?= e($provider['reset_label']) ?></p>
                            <p class="mt-1 text-[10px] leading-5 text-black"><?= e($provider['reset_note']) ?></p>
                        </div>
                    </div>

                    <div class="px-5 pt-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[10px] text-black">مصرف تو از پارسی‌بیت</p>
                            <p class="text-[10px] text-black"><?= fa_number($percent) ?>٪</p>
                        </div>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100" dir="ltr">
                            <div class="h-full rounded-full <?= $barClass ?>" style="width: <?= $percent ?>%"></div>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-black">
                            <span><?= e($provider['used_label']) ?></span>
                            <span class="font-medium">باقی‌مانده تقریبی: <?= e($provider['remaining_label']) ?></span>
                        </div>
                    </div>

                    <?php if (($provider['shared'] ?? '') !== ''): ?>
                        <p class="px-5 pt-3 text-[10px] leading-5 text-black"><?= e($provider['shared']) ?></p>
                    <?php endif; ?>

                    <div class="mt-3 divide-y divide-gray-100 border-t border-gray-100">
                        <?php foreach ($card['models'] as $row): ?>
                            <div class="flex items-center justify-between gap-3 px-5 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-medium text-black"><?= e($row['quota']['title']) ?></p>
                                    <p class="mt-0.5 text-[10px] text-black"><?= e($row['quota']['messages_label']) ?></p>
                                </div>
                                <button type="button" class="pb-btn-soft shrink-0 !px-2 !py-1.5 text-[10px]"
                                        data-model-quota="<?= (int) $row['model']['id'] ?>"
                                        aria-label="جزئیات سهمیه <?= e($row['quota']['title']) ?>">
                                    <?= View::capture('components/icon', ['name' => 'chart', 'size' => 13]) ?>
                                    سهمیه
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 px-5 py-3 text-[10px] text-black">
                        <span>بررسی منابع: <?= e($provider['checked']) ?></span>
                        <div class="flex items-center gap-3">
                            <?php if (($provider['dashboard'] ?? '') !== ''): ?>
                                <a href="<?= e($provider['dashboard']) ?>" target="_blank" rel="noopener noreferrer" class="text-brand-700 hover:underline">داشبورد سرویس</a>
                            <?php endif; ?>
                            <?php if (($provider['source'] ?? '') !== ''): ?>
                                <a href="<?= e($provider['source']) ?>" target="_blank" rel="noopener noreferrer" class="text-brand-700 hover:underline">منبع</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <section class="pb-card p-4 text-[11px] leading-6 text-black">
        <p class="font-semibold">چند نکته ساده</p>
        <ul class="mt-2 list-inside list-disc space-y-1">
            <li>سهمیه‌های رایگان می‌توانند بدون اطلاع قبلی تغییر کنند؛ تاریخ بررسی منابع بالای هر کارت نوشته شده است.</li>
            <li>«باقی‌مانده تقریبی» از مصرف محلی کم شده است، نه از داشبورد سرویس.</li>
            <li>اگر عدد دقیق می‌خواهی، دکمه «داشبورد سرویس» را بزن.</li>
        </ul>
    </section>

    <script type="application/json" id="quota-info-data"><?= json_encode($quotaMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?= View::capture('components/modal', ['id' => 'quota-info-modal', 'title' => 'سهمیه مدل']) ?>
</div>
