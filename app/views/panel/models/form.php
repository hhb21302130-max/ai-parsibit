<?php
/**
 * فرم افزودن/ویرایش مدل
 * @var array<string, mixed>|null $model
 * @var array<int, array<string, mixed>> $providers
 * @var array<int, array<string, mixed>> $categories
 * @var array<int, int> $selected  [category_id => priority]
 * @var int $providerId
 * @var string $action
 * @var array<string, mixed> $old @var array<string, string> $errors
 */
$old = $old ?? [];
$errors = $errors ?? [];
$isEdit = $model !== null;
$value = static function (string $key, string $default = '') use ($model, $old, $isEdit) {
    if (isset($old[$key])) {
        return (string) $old[$key];
    }
    if ($isEdit && isset($model[$key])) {
        return (string) $model[$key];
    }
    return $default;
};
$flag = static function (string $key, bool $default) use ($model, $old, $isEdit): bool {
    if (isset($old[$key])) {
        return (bool) $old[$key];
    }
    if ($isEdit) {
        return (int) $model[$key] === 1;
    }
    return $default;
};
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-gray-900"><?= $isEdit ? 'ویرایش مدل' : 'افزودن مدل' ?></h1>
            <p class="mt-1 text-xs text-gray-500">هر مدل به یک سرویس‌دهنده تعلق دارد و می‌تواند در چند دسته عضو باشد.</p>
        </div>
        <a href="<?= e(url('/panel/models')) ?>" class="pb-btn-ghost text-xs">بازگشت به لیست</a>
    </div>

    <form method="post" action="<?= e($action) ?>" class="grid gap-5 xl:grid-cols-[1.1fr_0.9fr]">
        <?= csrf_field() ?>

        <section class="pb-card space-y-4 p-5">
            <div>
                <label class="pb-label" for="provider_id">سرویس‌دهنده <span class="text-rose-500">*</span></label>
                <select id="provider_id" name="provider_id" class="pb-select" required>
                    <option value="">انتخاب کنید…</option>
                    <?php foreach ($providers as $provider): ?>
                        <option value="<?= (int) $provider['id'] ?>"
                            <?= (int) $value('provider_id', (string) $providerId) === (int) $provider['id'] ? 'selected' : '' ?>>
                            <?= e($provider['name_fa']) ?> (<?= e($provider['slug']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['provider_id'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['provider_id']) ?></p><?php endif; ?>
            </div>

            <div>
                <label class="pb-label" for="model_code">شناسه مدل در سرویس‌دهنده <span class="text-rose-500">*</span></label>
                <input id="model_code" name="model_code" dir="ltr" class="pb-input text-left"
                       value="<?= e($value('model_code')) ?>" placeholder="مثلاً llama-3.3-70b-versatile" required>
                <?php if (isset($errors['model_code'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['model_code']) ?></p><?php endif; ?>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="pb-label" for="display_name">نام نمایشی (انگلیسی)</label>
                    <input id="display_name" name="display_name" dir="ltr" class="pb-input text-left" value="<?= e($value('display_name')) ?>">
                </div>
                <div>
                    <label class="pb-label" for="display_name_fa">نام فارسی</label>
                    <input id="display_name_fa" name="display_name_fa" class="pb-input" value="<?= e($value('display_name_fa')) ?>">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="pb-label" for="context_window">طول کانتکست (توکن)</label>
                    <input id="context_window" name="context_window" type="number" min="0" class="pb-input" value="<?= e($value('context_window', '0')) ?>">
                </div>
                <div>
                    <label class="pb-label" for="max_output_tokens">حداکثر توکن خروجی (اختیاری)</label>
                    <input id="max_output_tokens" name="max_output_tokens" type="number" min="0" class="pb-input" value="<?= e($value('max_output_tokens', '0')) ?>">
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="supports_json" value="1" <?= $flag('supports_json', true) ? 'checked' : '' ?>
                           class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                    از خروجی JSON پشتیبانی می‌کند
                </label>
                <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="supports_stream" value="1" <?= $flag('supports_stream', true) ? 'checked' : '' ?>
                           class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                    از استریم پشتیبانی می‌کند
                </label>
                <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="is_active" value="1" <?= $flag('is_active', true) ? 'checked' : '' ?>
                           class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                    مدل فعال است
                </label>
                <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="is_direct" value="1" <?= $flag('is_direct', true) ? 'checked' : '' ?>
                           class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                    فراخوانی مستقیم مجاز است
                </label>
            </div>

            <div>
                <label class="pb-label" for="notes">یادداشت</label>
                <textarea id="notes" name="notes" rows="3" class="pb-textarea"><?= e($value('notes')) ?></textarea>
            </div>

            <div class="flex justify-end gap-2 border-t border-gray-100 pt-4">
                <a href="<?= e(url('/panel/models')) ?>" class="pb-btn-ghost text-xs">انصراف</a>
                <button type="submit" class="pb-btn-primary text-xs">ذخیره مدل</button>
            </div>
        </section>

        <section class="pb-card p-5">
            <h2 class="text-sm font-semibold text-gray-900">عضویت در دسته‌ها</h2>
            <p class="mt-1 text-xs leading-6 text-gray-500">
                عدد اولویت در هر دسته تعیین می‌کند مدل با چه ترتیبی انتخاب شود (عدد کمتر = اولویت بالاتر).
                خالی بگذارید تا مدل در آن دسته نباشد.
            </p>

            <div class="mt-4 space-y-2">
                <?php foreach ($categories as $category): ?>
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-100 px-3 py-2">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-medium text-gray-800"><?= e($category['name_fa']) ?></p>
                            <p dir="ltr" class="text-left text-[10px] text-gray-400"><?= e($category['slug']) ?></p>
                        </div>
                        <input type="number" min="0" max="999" name="category_priority[<?= (int) $category['id'] ?>]"
                               value="<?= isset($selected[(int) $category['id']]) ? (int) $selected[(int) $category['id']] : '' ?>"
                               class="pb-input !w-20 !py-1.5 text-center text-xs" placeholder="—">
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </form>
</div>
