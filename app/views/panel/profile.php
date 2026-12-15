<?php
/**
 * پروفایل کاربر
 * @var array<string, mixed> $user
 * @var array<string, mixed> $old @var array<string, string> $errors
 */
$old = $old ?? [];
$errors = $errors ?? [];
?>
<div class="mx-auto max-w-2xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black">پروفایل من</h1>
            <p class="mt-1 text-xs text-black">اطلاعات حساب خود را ویرایش کنید.</p>
        </div>
        <a href="<?= e(url('/panel/password')) ?>" class="pb-btn-soft text-xs">تغییر رمز عبور</a>
    </div>

    <form method="post" action="<?= e(url('/panel/profile')) ?>" class="pb-card space-y-5 p-5">
        <?= csrf_field() ?>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="pb-label" for="first_name">نام</label>
                <input id="first_name" name="first_name" class="pb-input" value="<?= e($old['first_name'] ?? $user['first_name']) ?>" required>
                <?php if (isset($errors['first_name'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['first_name']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="pb-label" for="last_name">نام خانوادگی</label>
                <input id="last_name" name="last_name" class="pb-input" value="<?= e($old['last_name'] ?? $user['last_name']) ?>" required>
                <?php if (isset($errors['last_name'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['last_name']) ?></p><?php endif; ?>
            </div>
        </div>

        <div>
            <label class="pb-label" for="mobile">شماره موبایل</label>
            <input id="mobile" dir="ltr" class="pb-input bg-gray-50 text-left" value="<?= e($user['mobile']) ?>" disabled>
            <p class="mt-1 text-[11px] text-black">شماره موبایل شناسه ورود شماست و قابل تغییر نیست.</p>
        </div>

        <div class="flex justify-end border-t border-gray-100 pt-4">
            <button type="submit" class="pb-btn-primary text-xs">ذخیره تغییرات</button>
        </div>
    </form>
</div>
