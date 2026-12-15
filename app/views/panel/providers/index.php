<?php
/**
 * لیست سرویس‌دهنده‌ها
 * @var array<int, array<string, mixed>> $providers
 * @var array<string, string> $drivers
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
            <p class="mt-1 text-xs text-black">سرویس‌دهنده‌ها و کلیدهای متصل به پارسی بیت.</p>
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

    <section class="pb-card overflow-hidden">
        <div class="pb-scroll-x">
            <table class="pb-table">
                <thead>
                <tr>
                    <th>سرویس‌دهنده</th>
                    <th>وضعیت</th>
                    <th>کلیدها</th>
                    <th>مدل‌ها</th>
                    <th class="text-left">عملیات</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($providers === []): ?>
                    <tr><td colspan="5" class="py-8 text-center text-xs text-black">سرویس‌دهنده‌ای ثبت نشده است.</td></tr>
                <?php endif; ?>
                <?php foreach ($providers as $provider): ?>
                    <tr>
                        <td>
                            <p class="text-xs font-medium text-black"><?= e($provider['name_fa']) ?></p>
                            <p dir="ltr" class="mt-0.5 text-left text-[10px] text-black"><?= e($provider['base_url'] !== '' ? $provider['base_url'] : $provider['slug']) ?></p>
                        </td>
                        <td>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] <?= $healthClass[$provider['health_status']] ?? $healthClass['healthy'] ?>">
                                <?= e($healthLabel[$provider['health_status']] ?? $provider['health_status']) ?>
                            </span>
                            <?php if ((int) $provider['is_active'] !== 1): ?>
                                <span class="text-[10px] text-black">(غیرفعال)</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-xs text-black"><?= fa_digits((string) $provider['keys_count']) ?></td>
                        <td class="text-xs text-black"><?= fa_digits((string) $provider['models_count']) ?></td>
                        <td>
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="<?= e(url('/panel/providers/' . $provider['id'] . '/edit')) ?>"
                                   class="pb-icon-btn" title="ویرایش و مدیریت کلیدها" aria-label="ویرایش">
                                    <?= View::capture('components/icon', ['name' => 'edit', 'size' => 15]) ?>
                                </a>
                                <form method="post" action="<?= e(url('/panel/providers/' . $provider['id'] . '/delete')) ?>"
                                      onsubmit="return confirm('سرویس‌دهنده و همه مدل‌های آن حذف شود؟');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="pb-icon-btn-danger" title="حذف" aria-label="حذف">
                                        <?= View::capture('components/icon', ['name' => 'trash', 'size' => 15]) ?>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <p class="text-[11px] text-black">برای دیدن نوع اتصال، تست و مدیریت کلیدها روی آیکن ویرایش بزنید.</p>
</div>
