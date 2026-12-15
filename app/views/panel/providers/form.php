<?php
/**
 * فرم افزودن/ویرایش سرویس‌دهنده + مدیریت کلیدها
 * @var array<string, mixed>|null $provider
 * @var array<string, string> $drivers
 * @var string $action
 * @var array<int, array<string, mixed>>|null $keys
 * @var string|null $accountId
 * @var array<string, mixed> $old @var array<string, string> $errors
 */
use App\Support\View;

$old = $old ?? [];
$errors = $errors ?? [];
$isEdit = $provider !== null;
$value = static function (string $key, string $default = '') use ($provider, $old, $isEdit) {
    if (isset($old[$key])) {
        return (string) $old[$key];
    }
    if ($isEdit && isset($provider[$key])) {
        return (string) $provider[$key];
    }
    return $default;
};
$currentDriver = $value('driver_type', 'openai');
$isActive = isset($old['is_active']) ? (bool) $old['is_active'] : (!$isEdit || (int) $provider['is_active'] === 1);
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black"><?= $isEdit ? 'ویرایش سرویس‌دهنده' : 'افزودن سرویس‌دهنده' ?></h1>
            <p class="mt-1 text-xs text-black">اطلاعات پایه و کلیدهای API این سرویس‌دهنده را مدیریت کنید.</p>
        </div>
        <a href="<?= e(url('/panel/providers')) ?>" class="pb-btn-ghost text-xs">بازگشت به لیست</a>
    </div>

    <form method="post" action="<?= e($action) ?>" class="pb-card space-y-4 p-5">
        <?= csrf_field() ?>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="pb-label" for="name_fa">نام فارسی <span class="text-rose-500">*</span></label>
                <input id="name_fa" name="name_fa" class="pb-input" value="<?= e($value('name_fa')) ?>" required>
                <?php if (isset($errors['name_fa'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['name_fa']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="pb-label" for="slug">شناسه انگلیسی <small class="text-black">(مثل groq)</small></label>
                <input id="slug" name="slug" dir="ltr" class="pb-input text-left" value="<?= e($value('slug')) ?>" required>
                <?php if (isset($errors['slug'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['slug']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="pb-label" for="driver_type">نوع اتصال</label>
                <select id="driver_type" name="driver_type" class="pb-select">
                    <?php foreach ($drivers as $driverKey => $driverLabel): ?>
                        <option value="<?= e($driverKey) ?>" <?= $currentDriver === $driverKey ? 'selected' : '' ?>><?= e($driverLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="pb-label" for="sort_order">ترتیب نمایش</label>
                <input id="sort_order" name="sort_order" type="number" min="0" class="pb-input" value="<?= e($value('sort_order', '100')) ?>">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="pb-label" for="base_url">آدرس پایه API</label>
                <input id="base_url" name="base_url" dir="ltr" class="pb-input text-left"
                       value="<?= e($value('base_url')) ?>" placeholder="https://api.groq.com/openai/v1">
                <?php if (isset($errors['base_url'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['base_url']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="pb-label" for="site_url">آدرس سایت سرویس‌دهنده</label>
                <input id="site_url" name="site_url" dir="ltr" class="pb-input text-left"
                       value="<?= e($value('site_url')) ?>" placeholder="https://console.groq.com/">
                <?php if (isset($errors['site_url'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['site_url']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="pb-label" for="account_id">Account ID (فقط کلادفلر)</label>
                <input id="account_id" name="account_id" dir="ltr" class="pb-input text-left"
                       value="<?= e($accountId ?? '') ?>" placeholder="93e229ec7f1127acb61cda241113b757">
                <p class="mt-1 text-[11px] text-black">برای Cloudflare Workers AI الزامی است و در آدرس استفاده می‌شود.</p>
            </div>
            <label class="mt-6 inline-flex cursor-pointer items-center gap-2 text-sm text-black">
                <input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>
                       class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                سرویس‌دهنده فعال باشد
            </label>
        </div>

        <div class="flex justify-end gap-2 border-t border-gray-100 pt-4">
            <a href="<?= e(url('/panel/providers')) ?>" class="pb-btn-ghost text-xs">انصراف</a>
            <button type="submit" class="pb-btn-primary text-xs">ذخیره</button>
        </div>
    </form>

    <?php if ($isEdit): ?>
        <section class="pb-card">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-black">کلیدهای API این سرویس‌دهنده</h2>
                <button type="button" class="pb-btn-soft !px-3 !py-1.5 text-[11px]" data-test-provider="<?= (int) $provider['id'] ?>">تست اتصال</button>
            </div>

            <div class="p-4" data-test-output="<?= (int) $provider['id'] ?>"></div>

            <div class="pb-scroll-x">
                <table class="pb-table">
                    <thead>
                    <tr><th>برچسب</th><th>ماسک</th><th>وضعیت</th><th>آخرین استفاده</th><th class="text-left">عملیات</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach (($keys ?? []) as $key): ?>
                        <tr>
                            <td class="text-xs font-medium text-black"><?= e($key['label']) ?></td>
                            <td><code dir="ltr" class="text-[11px] text-black"><?= e($key['key_hint']) ?></code></td>
                            <td class="text-[11px] text-black"><?= e($key['health_status']) ?><?= (int) $key['is_active'] === 1 ? '' : ' (غیرفعال)' ?></td>
                            <td class="text-[11px] text-black"><?= $key['last_used_at'] ? e(jdatetime((string) $key['last_used_at'])) : '—' ?></td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <form method="post" action="<?= e(url('/panel/providers/' . $provider['id'] . '/keys/' . $key['id'] . '/toggle')) ?>">
                                        <?= csrf_field() ?>
                                        <button class="text-[11px] text-black hover:text-brand-600" type="submit"><?= (int) $key['is_active'] === 1 ? 'غیرفعال' : 'فعال' ?></button>
                                    </form>
                                    <form method="post" action="<?= e(url('/panel/providers/' . $provider['id'] . '/keys/' . $key['id'] . '/delete')) ?>"
                                          onsubmit="return confirm('کلید حذف شود؟');">
                                        <?= csrf_field() ?>
                                        <button class="pb-icon-btn-danger" type="submit" title="حذف کلید" aria-label="حذف کلید">
                                            <?= View::capture('components/icon', ['name' => 'trash', 'size' => 14]) ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (($keys ?? []) === []): ?>
                        <tr><td colspan="5" class="py-5 text-center text-xs text-black">کلیدی ثبت نشده است.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <form method="post" action="<?= e(url('/panel/providers/' . $provider['id'] . '/keys')) ?>"
                  class="grid gap-2 border-t border-gray-100 bg-gray-50/60 p-4 sm:grid-cols-[1fr_2fr_1fr_auto] sm:items-end">
                <?= csrf_field() ?>
                <div>
                    <label class="pb-label text-[11px]">برچسب</label>
                    <input name="label" class="pb-input !py-2 text-xs" placeholder="کلید دوم">
                </div>
                <div>
                    <label class="pb-label text-[11px]">کلید API</label>
                    <input name="api_key" dir="ltr" class="pb-input !py-2 text-left text-xs" placeholder="sk-..." required>
                </div>
                <div>
                    <label class="pb-label text-[11px]">Account ID (اختیاری)</label>
                    <input name="account_id" dir="ltr" class="pb-input !py-2 text-left text-xs" placeholder="">
                </div>
                <button type="submit" class="pb-btn-primary !py-2 text-xs">افزودن</button>
            </form>
        </section>
    <?php endif; ?>
</div>
