<?php
/**
 * فرم کاربر
 * @var array<string, mixed>|null $user
 * @var string $action
 * @var array<string, mixed> $old @var array<string, string> $errors
 */
$old = $old ?? [];
$errors = $errors ?? [];
$isEdit = $user !== null;
$value = static function (string $key, string $default = '') use ($user, $old, $isEdit) {
    if (isset($old[$key])) {
        return (string) $old[$key];
    }
    if ($isEdit && isset($user[$key])) {
        return (string) $user[$key];
    }
    return $default;
};
$isActive = isset($old['is_active']) ? (bool) $old['is_active'] : (!$isEdit || (int) $user['is_active'] === 1);
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-gray-900"><?= $isEdit ? 'ویرایش کاربر' : 'افزودن کاربر' ?></h1>
            <p class="mt-1 text-xs text-gray-500">سهمیه روزانه بر مبنای نیمه‌شب تهران محاسبه می‌شود.</p>
        </div>
        <a href="<?= e(url('/panel/users')) ?>" class="pb-btn-ghost text-xs">بازگشت</a>
    </div>

    <form method="post" action="<?= e($action) ?>" class="pb-card space-y-4 p-5">
        <?= csrf_field() ?>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="pb-label" for="first_name">نام</label>
                <input id="first_name" name="first_name" class="pb-input" value="<?= e($value('first_name')) ?>" required>
                <?php if (isset($errors['first_name'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['first_name']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="pb-label" for="last_name">نام خانوادگی</label>
                <input id="last_name" name="last_name" class="pb-input" value="<?= e($value('last_name')) ?>" required>
                <?php if (isset($errors['last_name'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['last_name']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="pb-label" for="mobile">شماره موبایل</label>
                <input id="mobile" name="mobile" dir="ltr" class="pb-input text-left" value="<?= e($value('mobile')) ?>" required>
                <?php if (isset($errors['mobile'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['mobile']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="pb-label" for="password">رمز عبور <?= $isEdit ? '(خالی = بدون تغییر)' : '' ?></label>
                <input id="password" name="password" type="password" class="pb-input" <?= $isEdit ? '' : 'required' ?>>
                <?php if (isset($errors['password'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['password']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="pb-label" for="role">سمت</label>
                <select id="role" name="role" class="pb-select">
                    <option value="user" <?= $value('role', 'user') === 'user' ? 'selected' : '' ?>>کاربر</option>
                    <option value="admin" <?= $value('role') === 'admin' ? 'selected' : '' ?>>مدیر سیستم (سوپر ادمین)</option>
                </select>
            </div>
            <div>
                <label class="pb-label" for="plan">طرح</label>
                <select id="plan" name="plan" class="pb-select">
                    <option value="free" <?= $value('plan', 'free') === 'free' ? 'selected' : '' ?>>رایگان</option>
                    <option value="monthly" <?= $value('plan') === 'monthly' ? 'selected' : '' ?>>ماهانه</option>
                </select>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="pb-label" for="chat_daily_limit">سهمیه روزانه چت</label>
                <input id="chat_daily_limit" name="chat_daily_limit" type="number" min="0" class="pb-input" value="<?= e($value('chat_daily_limit', '10')) ?>">
            </div>
            <div>
                <label class="pb-label" for="api_daily_limit">سهمیه روزانه API</label>
                <input id="api_daily_limit" name="api_daily_limit" type="number" min="0" class="pb-input" value="<?= e($value('api_daily_limit', '10')) ?>">
            </div>
        </div>

        <?php if ($isEdit): ?>
            <div class="sm:w-1/2">
                <label class="pb-label" for="font_weight">وزن فونت کاربر</label>
                <select id="font_weight" name="font_weight" class="pb-select">
                    <?php foreach ([300, 400, 500, 600, 700] as $weight): ?>
                        <option value="<?= $weight ?>" <?= (int) $value('font_weight', '400') === $weight ? 'selected' : '' ?>><?= fa_digits((string) $weight) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>
                   class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
            حساب فعال باشد
        </label>

        <div class="flex justify-end gap-2 border-t border-gray-100 pt-4">
            <a href="<?= e(url('/panel/users')) ?>" class="pb-btn-ghost text-xs">انصراف</a>
            <button type="submit" class="pb-btn-primary text-xs">ذخیره</button>
        </div>
    </form>
</div>
