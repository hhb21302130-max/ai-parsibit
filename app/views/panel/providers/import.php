<?php
/**
 * درج گروهی کلیدهای API برای همه سرویس‌دهنده‌ها
 * @var array<int, array<string, mixed>> $providers
 * @var array<int, array<int, array<string, mixed>>> $existingKeys
 */
use App\Support\View;

$totalExisting = 0;
foreach ($existingKeys as $rows) {
    $totalExisting += count($rows);
}
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black">درج گروهی کلیدهای API</h1>
            <p class="mt-1 text-xs text-black">
                کلید هر سرویس‌دهنده را یک‌بار اینجا بگذارید؛ همه کلیدها با یک دکمه ثبت و رمزنگاری می‌شوند. بدون نیاز به ترمینال یا فایل محلی.
            </p>
        </div>
        <a href="<?= e(url('/panel/providers')) ?>" class="pb-btn-ghost text-xs">
            <?= View::capture('components/icon', ['name' => 'arrow-left', 'size' => 16]) ?>
            بازگشت به لیست سایت‌ها
        </a>
    </div>

    <div class="rounded-2xl border border-brand-100 bg-brand-50 p-4 text-xs leading-6 text-black">
        <p class="font-semibold">چطور کار می‌کند؟</p>
        <ul class="mt-2 list-inside list-disc space-y-1">
            <li>کلیدها با AES-256-GCM رمزنگاری می‌شوند و فقط اثر انگشت ماسک‌شده آن‌ها در لیست نمایش داده می‌شود.</li>
            <li>کلید تکراری دوباره ثبت نمی‌شود؛ می‌توانید این صفحه را چند بار برای افزودن کلید جدید استفاده کنید.</li>
            <li>برای Cloudflare، فیلد Account ID را هم پر کنید (مقدار فعلی از تنظیمات سرویس‌دهنده خوانده می‌شود).</li>
            <li>بعد از درج، از همان صفحه «تست اتصال» را بزنید تا وضعیت هر سرویس‌دهنده مشخص شود.</li>
        </ul>
        <p class="mt-2">
            مجموع کلیدهای ثبت‌شده فعلی: <b><?= fa_digits((string) $totalExisting) ?></b>
        </p>
    </div>

    <?php if ($providers === []): ?>
        <div class="pb-empty">هنوز سرویس‌دهنده‌ای ثبت نشده است. ابتدا از صفحه «لیست سایت‌ها» سرویس‌دهنده اضافه کنید.</div>
    <?php else: ?>
        <form method="post" action="<?= e(url('/panel/providers/import')) ?>" class="space-y-4" data-key-import>
            <?= csrf_field() ?>

            <div class="pb-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 bg-gray-50/70 px-4 py-3">
                    <h2 class="text-sm font-semibold text-black">کلید هر سرویس‌دهنده</h2>
                    <span class="text-[11px] text-black">فیلدهای خالی نادیده گرفته می‌شوند</span>
                </div>

                <?php foreach ($providers as $provider): ?>
                    <?php
                    $providerId = (int) $provider['id'];
                    $slug = (string) $provider['slug'];
                    $providerKeys = $existingKeys[$providerId] ?? [];
                    $isCloudflare = (string) $provider['driver_type'] === 'cloudflare';
                    $accountId = '';
                    if ((string) ($provider['extra_config'] ?? '') !== '') {
                        $decodedExtra = json_decode((string) $provider['extra_config'], true);
                        if (is_array($decodedExtra)) {
                            $accountId = (string) ($decodedExtra['account_id'] ?? '');
                        }
                    }
                    ?>
                    <div class="grid gap-3 border-b border-gray-100 p-4 last:border-b-0 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.4fr)] lg:items-start">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-semibold text-black"><?= e($provider['name_fa']) ?></h3>
                                <span dir="ltr" class="rounded-md bg-gray-100 px-2 py-0.5 text-[10px] text-black"><?= e($slug) ?></span>
                                <?php if ((int) $provider['is_active'] !== 1): ?>
                                    <span class="rounded-full border border-gray-200 bg-gray-50 px-2 py-0.5 text-[10px] text-black">غیرفعال</span>
                                <?php endif; ?>
                            </div>
                            <p class="mt-1 text-[11px] leading-5 text-black">
                                <?= fa_digits((string) ((int) ($provider['models_count'] ?? 0))) ?> مدل ·
                                <?= fa_digits((string) count($providerKeys)) ?> کلید ثبت‌شده
                            </p>
                            <?php if ($providerKeys !== []): ?>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <?php foreach ($providerKeys as $keyRow): ?>
                                        <span dir="ltr" class="rounded-md border border-gray-200 bg-white px-2 py-0.5 text-[10px] text-black">
                                            <?= e((string) $keyRow['key_hint']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="space-y-2">
                            <div>
                                <label class="pb-label" for="key-<?= $providerId ?>">کلید API جدید</label>
                                <input id="key-<?= $providerId ?>" type="text" name="keys[<?= $providerId ?>]"
                                       class="pb-input text-left font-mono text-xs" dir="ltr" autocomplete="off" spellcheck="false"
                                       placeholder="کلید را اینجا بچسبانید…"
                                       data-key-input="<?= e($slug) ?>">
                            </div>

                            <?php if ($isCloudflare): ?>
                                <div>
                                    <label class="pb-label" for="account-<?= $providerId ?>">Account ID (برای Cloudflare)</label>
                                    <input id="account-<?= $providerId ?>" type="text" name="account_ids[<?= $providerId ?>]"
                                           value="<?= e($accountId) ?>"
                                           class="pb-input text-left font-mono text-xs" dir="ltr" autocomplete="off" spellcheck="false"
                                           placeholder="account id…"
                                           data-account-input="<?= e($slug) ?>">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-black" data-import-status></p>
                <button type="submit" class="pb-btn-primary text-xs" data-import-submit>
                    <?= View::capture('components/icon', ['name' => 'check', 'size' => 16]) ?>
                    درج همه کلیدها
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>
