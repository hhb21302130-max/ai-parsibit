<?php
/**
 * فرم دسته + اولویت مدل‌ها
 * @var array<string, mixed>|null $category
 * @var array<int, array<string, mixed>> $models
 * @var array<int, int> $selected
 * @var string $action
 * @var array<string, mixed> $old @var array<string, string> $errors
 */
use App\Support\View;

$old = $old ?? [];
$errors = $errors ?? [];
$isEdit = $category !== null;
$value = static function (string $key, string $default = '') use ($category, $old, $isEdit) {
    if (isset($old[$key])) {
        return (string) $old[$key];
    }
    if ($isEdit && isset($category[$key])) {
        return (string) $category[$key];
    }
    return $default;
};
$isActive = isset($old['is_active']) ? (bool) $old['is_active'] : (!$isEdit || (int) $category['is_active'] === 1);
$priorityHelp = "عدد اولویت فقط داخل همین دسته معنا دارد.\n\nمثال: اگر سه مدل با اولویت ۱، ۲ و ۳ بگذاری، درخواست ابتدا به مدل اولویت ۱ می‌رود. اگر آن مدل غیرفعال باشد، در Cooldown باشد یا خطا 429، خطای 5xx و تایم‌اوت بدهد، سیستم سراغ اولویت ۲ و بعد ۳ می‌رود.\n\nاگر مدل اول پاسخ سالم بدهد، بقیه امتحان نمی‌شوند. خطای 400 مثل ورودی نامعتبر به مدل بعدی منتقل نمی‌شود.\n\nعدد کمتر همیشه جلوتر است؛ خالی یا صفر یعنی مدل عضو این دسته نیست. بهتر است به هر مدل عدد یکتا بدهی. تعداد تلاش‌ها از تنظیم «حداکثر تلاش مجدد» پیروی می‌کند.";
$sortHelp = "این عدد فقط ترتیب نمایش دسته در پنل و لیست مدل‌ها را تعیین می‌کند و روی ترتیب پرسش از مدل‌ها اثری ندارد. برای ترتیب واقعی درخواست، اولویت هر مدل را در همین صفحه تنظیم کن.";
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black"><?= $isEdit ? 'ویرایش دسته' : 'افزودن دسته' ?></h1>
            <p class="mt-1 text-xs text-black">شناسه دسته همان مقدار فیلد model در درخواست‌های API است.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" class="pb-btn-soft !px-3 !py-2 text-xs" data-modal-open="category-help"
                    data-modal-title="عدد اولویت یعنی چه؟" data-modal-body="<?= e($priorityHelp) ?>">
                <?= View::capture('components/icon', ['name' => 'info', 'size' => 15]) ?>
                اولویت چطور کار می‌کند؟
            </button>
            <a href="<?= e(url('/panel/categories')) ?>" class="pb-btn-ghost text-xs">بازگشت</a>
        </div>
    </div>

    <form method="post" action="<?= e($action) ?>" class="grid gap-5 xl:grid-cols-[0.85fr_1.15fr]">
        <?= csrf_field() ?>

        <section class="pb-card space-y-4 p-5">
            <div>
                <label class="pb-label" for="slug">شناسه انگلیسی <span class="text-rose-500">*</span></label>
                <input id="slug" name="slug" dir="ltr" class="pb-input text-left" value="<?= e($value('slug')) ?>" placeholder="parsibit-persian" required>
                <?php if (isset($errors['slug'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['slug']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="pb-label" for="name_fa">نام فارسی <span class="text-rose-500">*</span></label>
                <input id="name_fa" name="name_fa" class="pb-input" value="<?= e($value('name_fa')) ?>" required>
                <?php if (isset($errors['name_fa'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['name_fa']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="pb-label" for="description">توضیح کوتاه</label>
                <textarea id="description" name="description" rows="3" class="pb-textarea"><?= e($value('description')) ?></textarea>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <span class="flex items-center gap-1.5">
                        <label class="pb-label !mb-0" for="sort_order">ترتیب نمایش</label>
                        <button type="button" class="pb-info-btn" aria-label="توضیح ترتیب نمایش" data-modal-open="category-help"
                                data-modal-title="ترتیب نمایش" data-modal-body="<?= e($sortHelp) ?>">
                            <?= View::capture('components/icon', ['name' => 'info', 'size' => 12]) ?>
                        </button>
                    </span>
                    <input id="sort_order" name="sort_order" type="number" min="0" class="pb-input mt-1.5" value="<?= e($value('sort_order', '100')) ?>">
                </div>
                <label class="mt-6 inline-flex cursor-pointer items-center gap-2 text-sm text-black">
                    <input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>
                           class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                    دسته فعال باشد
                </label>
            </div>
            <div class="flex justify-end gap-2 border-t border-gray-100 pt-4">
                <a href="<?= e(url('/panel/categories')) ?>" class="pb-btn-ghost text-xs">انصراف</a>
                <button type="submit" class="pb-btn-primary text-xs">ذخیره</button>
            </div>
        </section>

        <section class="pb-card p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-black">مدل‌های این دسته</h2>
                    <p class="mt-1 text-xs leading-6 text-black">
                        عدد کمتر = زودتر پرسیده می‌شود. خالی یا صفر یعنی مدل در این دسته نیست.
                    </p>
                </div>
                <button type="button" class="pb-info-btn" aria-label="توضیح اولویت" data-modal-open="category-help"
                        data-modal-title="عدد اولویت یعنی چه؟" data-modal-body="<?= e($priorityHelp) ?>">
                    <?= View::capture('components/icon', ['name' => 'info', 'size' => 12]) ?>
                </button>
            </div>

            <div class="mt-3 rounded-xl border border-brand-100 bg-brand-50/60 p-3" data-priority-preview></div>

            <div class="mt-4 max-h-[32rem] space-y-2 overflow-y-auto pl-1">
                <?php if ($models === []): ?>
                    <p class="py-8 text-center text-xs text-black">ابتدا از بخش «لیست مدل‌ها» مدل اضافه کنید.</p>
                <?php endif; ?>
                <?php foreach ($models as $model): ?>
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-100 px-3 py-2">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-medium text-black">
                                <?= e($model['display_name_fa'] !== '' ? $model['display_name_fa'] : $model['display_name']) ?>
                            </p>
                            <p class="mt-0.5 truncate text-[10px] text-black">
                                <?= e($model['provider_name']) ?> · <span dir="ltr"><?= e($model['model_code']) ?></span>
                            </p>
                        </div>
                        <input type="number" min="0" max="999" name="model_priority[<?= (int) $model['id'] ?>]"
                               value="<?= isset($selected[(int) $model['id']]) ? (int) $selected[(int) $model['id']] : '' ?>"
                               class="pb-input !w-20 !py-1.5 text-center text-xs" placeholder="—"
                               data-priority-model data-priority-id="<?= (int) $model['id'] ?>"
                               data-priority-name="<?= e($model['display_name_fa'] !== '' ? $model['display_name_fa'] : $model['display_name']) ?>"
                               aria-label="اولویت <?= e($model['display_name_fa'] !== '' ? $model['display_name_fa'] : $model['display_name']) ?>">
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </form>

    <?= View::capture('components/modal', ['id' => 'category-help', 'title' => 'عدد اولویت یعنی چه؟']) ?>
</div>
