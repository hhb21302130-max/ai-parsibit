<?php
/**
 * لیست سرویس‌دهنده‌ها (سایت‌هایی که کلید API از آن‌ها گرفته‌ایم)
 * @var array<int, array<string, mixed>> $providers
 * @var array<int, array<int, array<string, mixed>>> $keys
 * @var array<string, string> $drivers
 * @var array{total:int, active:int, problems:int} $stats
 */
use App\Support\View;

$healthLabel = ['healthy' => 'سالم', 'cooldown' => 'در استراحت', 'disabled' => 'غیرفعال'];
$healthClass = [
    'healthy' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
    'cooldown' => 'border-amber-200 bg-amber-50 text-amber-700',
    'disabled' => 'border-rose-200 bg-rose-50 text-rose-700',
];
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black">لیست سایت‌ها</h1>
            <p class="mt-1 text-xs text-black">
                هر سایت با کلید اختصاصی خودش ثبت می‌شود؛ امکان ثبت چند کلید برای هر سرویس‌دهنده وجود دارد.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= e(url('/panel/providers/import')) ?>" class="pb-btn-ghost text-xs">
                <?= View::capture('components/icon', ['name' => 'key', 'size' => 16]) ?>
                درج گروهی کلیدها
            </a>
            <a href="<?= e(url('/panel/providers/create')) ?>" class="pb-btn-primary text-xs">
                <?= View::capture('components/icon', ['name' => 'plus', 'size' => 16]) ?>
                افزودن سرویس‌دهنده
            </a>
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="pb-stat"><span class="pb-stat-label">کل سرویس‌دهنده‌ها</span><span class="pb-stat-value"><?= fa_digits((string) $stats['total']) ?></span></div>
        <div class="pb-stat"><span class="pb-stat-label">فعال</span><span class="pb-stat-value"><?= fa_digits((string) $stats['active']) ?></span></div>
        <div class="pb-stat"><span class="pb-stat-label">کلیدهای دارای مشکل</span><span class="pb-stat-value <?= $stats['problems'] > 0 ? 'text-rose-600' : '' ?>"><?= fa_digits((string) $stats['problems']) ?></span></div>
    </div>

    <?php if ($providers === []): ?>
        <div class="pb-empty">هنوز سرویس‌دهنده‌ای ثبت نشده است. با «افزودن سرویس‌دهنده» شروع کنید.</div>
    <?php endif; ?>

    <div class="space-y-4">
        <?php foreach ($providers as $provider): ?>
            <?php $providerKeys = $keys[(int) $provider['id']] ?? []; ?>
            <article class="pb-card overflow-hidden" data-provider-row="<?= (int) $provider['id'] ?>">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 p-4 sm:p-5">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-semibold text-black"><?= e($provider['name_fa']) ?></h2>
                            <span dir="ltr" class="rounded-md bg-gray-100 px-2 py-0.5 text-[10px] text-black"><?= e($provider['slug']) ?></span>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] <?= $healthClass[$provider['health_status']] ?? $healthClass['healthy'] ?>">
                                <?= e($healthLabel[$provider['health_status']] ?? $provider['health_status']) ?>
                            </span>
                            <?php if ((int) $provider['is_active'] !== 1): ?>
                                <span class="rounded-full border border-gray-200 bg-gray-50 px-2 py-0.5 text-[10px] text-black">غیرفعال</span>
                            <?php endif; ?>
                        </div>
                        <p dir="ltr" class="mt-2 truncate text-left text-[11px] text-black">
                            <?= e($provider['base_url'] !== '' ? $provider['base_url'] : '—') ?>
                        </p>
                        <p class="mt-1 text-[11px] text-black">
                            نوع اتصال: <?= e($drivers[$provider['driver_type']] ?? $provider['driver_type']) ?>
                            · <?= fa_digits((string) $provider['keys_count']) ?> کلید فعال
                            · <?= fa_digits((string) $provider['models_count']) ?> مدل
                        </p>
                        <?php if ($provider['health_status'] !== 'healthy' && !empty($provider['last_error_message'])): ?>
                            <p class="mt-2 max-w-2xl rounded-lg bg-rose-50 px-2 py-1 text-[11px] leading-5 text-rose-700">
                                آخرین خطا: <?= e($provider['last_error_message']) ?>
                                <?php if (!empty($provider['cooldown_until'])): ?>
                                    · تا <?= e(jdatetime((string) $provider['cooldown_until'])) ?>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="pb-btn-soft !px-3 !py-1.5 text-[11px]"
                                data-test-provider="<?= (int) $provider['id'] ?>">تست اتصال</button>
                        <a href="<?= e(url('/panel/providers/' . $provider['id'] . '/edit')) ?>" class="pb-btn-ghost !px-3 !py-1.5 text-[11px]">ویرایش</a>
                        <form method="post" action="<?= e(url('/panel/providers/' . $provider['id'] . '/delete')) ?>"
                              onsubmit="return confirm('سرویس‌دهنده و همه مدل‌های آن حذف شود؟');">
                            <?= csrf_field() ?>
                            <button type="submit" class="pb-btn-danger !px-3 !py-1.5 text-[11px]">حذف</button>
                        </form>
                    </div>
                </div>

                <div class="p-4 sm:p-5" data-test-output="<?= (int) $provider['id'] ?>"></div>

                <div class="pb-scroll-x">
                    <table class="pb-table">
                        <thead>
                        <tr>
                            <th>کلید</th>
                            <th>ماسک</th>
                            <th>وضعیت</th>
                            <th>آخرین استفاده</th>
                            <th>خطای اخیر</th>
                            <th class="text-left">عملیات</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($providerKeys === []): ?>
                            <tr><td colspan="6" class="py-5 text-center text-xs text-black">کلیدی ثبت نشده است.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($providerKeys as $key): ?>
                            <tr>
                                <td class="text-xs font-medium text-black"><?= e($key['label']) ?></td>
                                <td><code dir="ltr" class="text-[11px] text-black"><?= e($key['key_hint']) ?></code></td>
                                <td>
                                    <span class="rounded-full border px-2 py-0.5 text-[10px] <?= $healthClass[$key['health_status']] ?? $healthClass['healthy'] ?>">
                                        <?= e($healthLabel[$key['health_status']] ?? $key['health_status']) ?>
                                    </span>
                                    <?php if ((int) $key['is_active'] !== 1): ?>
                                        <span class="text-[10px] text-black">(غیرفعال)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap text-[11px] text-black"><?= $key['last_used_at'] ? e(jdatetime((string) $key['last_used_at'])) : '—' ?></td>
                                <td class="max-w-56 text-[11px] text-rose-600"><?= e((string) ($key['last_error_message'] ?? '')) ?></td>
                                <td>
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <form method="post" action="<?= e(url('/panel/providers/' . $provider['id'] . '/keys/' . $key['id'] . '/toggle')) ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="text-[11px] text-black hover:text-brand-600">
                                                <?= (int) $key['is_active'] === 1 ? 'غیرفعال‌سازی' : 'فعال‌سازی' ?>
                                            </button>
                                        </form>
                                        <form method="post" action="<?= e(url('/panel/providers/' . $provider['id'] . '/keys/' . $key['id'] . '/reset')) ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="text-[11px] text-emerald-600 hover:text-emerald-700">بازنشانی سلامت</button>
                                        </form>
                                        <form method="post" action="<?= e(url('/panel/providers/' . $provider['id'] . '/keys/' . $key['id'] . '/delete')) ?>"
                                              onsubmit="return confirm('این کلید حذف شود؟');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="text-[11px] text-rose-600 hover:text-rose-700">حذف</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <form method="post" action="<?= e(url('/panel/providers/' . $provider['id'] . '/keys')) ?>"
                      class="grid gap-2 border-t border-gray-100 bg-gray-50/60 p-4 sm:grid-cols-[1fr_2fr_auto] sm:items-end">
                    <?= csrf_field() ?>
                    <div>
                        <label class="pb-label text-[11px]" for="label-<?= (int) $provider['id'] ?>">برچسب کلید</label>
                        <input id="label-<?= (int) $provider['id'] ?>" name="label" class="pb-input !py-2 text-xs" placeholder="کلید اصلی">
                    </div>
                    <div>
                        <label class="pb-label text-[11px]" for="key-<?= (int) $provider['id'] ?>">کلید API (رمزنگاری‌شده ذخیره می‌شود)</label>
                        <input id="key-<?= (int) $provider['id'] ?>" name="api_key" dir="ltr" class="pb-input !py-2 text-left text-xs" placeholder="sk-..." required>
                    </div>
                    <button type="submit" class="pb-btn-primary !py-2 text-xs">افزودن کلید</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</div>
