<?php
/** @var array<string, mixed> $old @var array<string, string> $errors @var string $next */
$old = $old ?? [];
$errors = $errors ?? [];
$next = $next ?? '';
?>
<section class="pb-section">
    <div class="pb-container">
        <div class="mx-auto w-full max-w-md">
            <div class="mb-6 text-center">
                <h1 class="text-2xl font-bold text-gray-900">ورود به پنل کاربری</h1>
                <p class="mt-2 text-sm text-gray-500">با شماره موبایل و رمز عبور وارد شوید.</p>
            </div>

            <form method="post" action="<?= e(url('/login') . ($next !== '' ? '?next=' . urlencode($next) : '')) ?>"
                  class="pb-card-pad space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label class="pb-label" for="mobile">شماره موبایل</label>
                    <input id="mobile" name="mobile" type="tel" inputmode="numeric" autocomplete="username"
                           value="<?= e($old['mobile'] ?? '') ?>" placeholder="۰۹۱۲۳۴۵۶۷۸۹" dir="ltr"
                           class="pb-input text-left <?= isset($errors['mobile']) ? '!border-rose-300' : '' ?>" required>
                    <?php if (isset($errors['mobile'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600"><?= e($errors['mobile']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="pb-label" for="password">رمز عبور</label>
                    <input id="password" name="password" type="password" autocomplete="current-password"
                           class="pb-input <?= isset($errors['password']) ? '!border-rose-300' : '' ?>" required>
                    <?php if (isset($errors['password'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600"><?= e($errors['password']) ?></p>
                    <?php endif; ?>
                </div>

                <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="remember" value="1" checked
                           class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                    مرا به خاطر بسپار (۳۰ روز)
                </label>

                <button type="submit" class="pb-btn-primary w-full">ورود</button>

                <p class="text-center text-xs text-gray-500">
                    حساب ندارید؟
                    <a class="pb-link" href="<?= e(url('/register')) ?>">ثبت‌نام کنید</a>
                </p>
            </form>

            <p class="mt-6 text-center text-[11px] leading-6 text-gray-400">
                ورود شما به معنی پذیرش قوانین استفاده منصفانه است.
            </p>
        </div>
    </div>
</section>
