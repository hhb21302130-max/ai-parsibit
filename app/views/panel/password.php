<?php
/**
 * تغییر رمز عبور (صفحه مجزا)
 * @var array<string, mixed> $old @var array<string, string> $errors
 */
$errors = $errors ?? [];
$old = $old ?? [];
?>
<div class="mx-auto max-w-xl space-y-5">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black">تغییر رمز عبور</h1>
            <p class="mt-1 text-xs text-black">رمز جدید باید حداقل ۸ کاراکتر باشد.</p>
        </div>
        <a href="<?= e(url('/panel/profile')) ?>" class="pb-btn-ghost text-xs">بازگشت</a>
    </div>

    <form method="post" action="<?= e(url('/panel/password')) ?>" class="pb-card space-y-4 p-5">
        <?= csrf_field() ?>

        <div>
            <label class="pb-label" for="current_password">رمز فعلی</label>
            <input id="current_password" name="current_password" type="password" class="pb-input" required>
            <?php if (isset($errors['current_password'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['current_password']) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="pb-label" for="new_password">رمز جدید</label>
            <input id="new_password" name="password" type="password" class="pb-input" required>
            <?php if (isset($errors['password'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['password']) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="pb-label" for="password_confirmation">تکرار رمز جدید</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="pb-input" required>
        </div>

        <div class="flex justify-end border-t border-gray-100 pt-4">
            <button type="submit" class="pb-btn-primary text-xs">ذخیره رمز جدید</button>
        </div>
    </form>
</div>
