<?php
/**
 * پروفایل کاربر
 * @var array<string, mixed> $user
 * @var list<int> $weights
 * @var int $tokensCount
 * @var array{chat:int, api:int, total:int} $usage
 * @var array<string, mixed> $old @var array<string, string> $errors
 */
$old = $old ?? [];
$errors = $errors ?? [];
$currentWeight = (int) ($user['font_weight'] ?? 400);
?>
<div class="grid gap-5 xl:grid-cols-[1.4fr_0.6fr]">
    <div class="space-y-5">
        <form method="post" action="<?= e(url('/panel/profile')) ?>" class="pb-card space-y-4 p-5">
            <?= csrf_field() ?>
            <div>
                <h1 class="text-sm font-semibold text-gray-900">اطلاعات حساب</h1>
                <p class="mt-1 text-xs text-gray-500">شماره موبایل شما شناسه ورود است و از اینجا قابل تغییر نیست.</p>
            </div>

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

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="pb-label" for="mobile">شماره موبایل</label>
                    <input id="mobile" dir="ltr" class="pb-input bg-gray-50 text-left" value="<?= e($user['mobile']) ?>" disabled>
                </div>
                <div>
                    <label class="pb-label" for="font_weight">وزن فونت</label>
                    <select id="font_weight" name="font_weight" class="pb-select">
                        <?php foreach ($weights as $weight): ?>
                            <option value="<?= (int) $weight ?>" <?= $currentWeight === (int) $weight ? 'selected' : '' ?>>
                                <?= fa_digits((string) $weight) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['font_weight'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['font_weight']) ?></p><?php endif; ?>
                    <p class="mt-1 text-[11px] text-gray-400">وزن فونت روی همه صفحات پنل و سایت اعمال می‌شود.</p>
                </div>
            </div>

            <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-3 text-sm leading-7 text-gray-700">
                نمونه متن با وزن انتخابی: هوش مصنوعی پارسی بیت، دسترسی ساده به بهترین مدل‌های دنیا.
            </div>

            <div class="flex justify-end border-t border-gray-100 pt-4">
                <button type="submit" class="pb-btn-primary text-xs">ذخیره تغییرات</button>
            </div>
        </form>

        <form method="post" action="<?= e(url('/panel/profile/password')) ?>" class="pb-card space-y-4 p-5">
            <?= csrf_field() ?>
            <div>
                <h2 class="text-sm font-semibold text-gray-900">تغییر رمز عبور</h2>
                <p class="mt-1 text-xs text-gray-500">حداقل ۸ کاراکتر. بعد از تغییر، نشست‌های دیگر بسته نمی‌شوند.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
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
            </div>

            <div class="flex justify-end border-t border-gray-100 pt-4">
                <button type="submit" class="pb-btn-primary text-xs">تغییر رمز</button>
            </div>
        </form>
    </div>

    <aside class="space-y-4">
        <div class="pb-card p-5">
            <h2 class="text-xs font-semibold text-gray-900">خلاصه حساب</h2>
            <dl class="mt-3 space-y-2 text-xs text-gray-600">
                <div class="flex items-center justify-between"><dt>سمت</dt><dd class="font-medium text-gray-900"><?= $user['role'] === 'admin' ? 'مدیر سیستم' : 'کاربر' ?></dd></div>
                <div class="flex items-center justify-between"><dt>طرح</dt><dd class="font-medium text-gray-900"><?= $user['plan'] === 'monthly' ? 'ماهانه' : 'رایگان' ?></dd></div>
                <div class="flex items-center justify-between"><dt>کلیدهای API فعال</dt><dd class="font-medium text-gray-900"><?= fa_digits((string) $tokensCount) ?></dd></div>
                <div class="flex items-center justify-between"><dt>مصرف امروز (چت)</dt><dd class="font-medium text-gray-900"><?= fa_digits((string) $usage['chat']) ?></dd></div>
                <div class="flex items-center justify-between"><dt>مصرف امروز (API)</dt><dd class="font-medium text-gray-900"><?= fa_digits((string) $usage['api']) ?></dd></div>
                <div class="flex items-center justify-between"><dt>تاریخ عضویت</dt><dd class="font-medium text-gray-900"><?= e(jdate((string) $user['created_at'])) ?></dd></div>
            </dl>
        </div>
        <div class="rounded-2xl border border-brand-100 bg-brand-50 p-4 text-xs leading-6 text-brand-800">
            برای دریافت نسخه پشتیبان از تنظیمات یا کلیدها، با پشتیبانی تماس بگیرید.
        </div>
    </aside>
</div>
