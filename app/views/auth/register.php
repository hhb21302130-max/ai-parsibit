<?php
/** @var array<string, mixed> $old @var array<string, string> $errors */
$old = $old ?? [];
$errors = $errors ?? [];
$field = static fn (string $key): string => 'pb-input' . (isset($errors[$key]) ? ' !border-rose-300' : '');
?>
<section class="pb-section">
    <div class="pb-container">
        <div class="mx-auto grid w-full max-w-4xl gap-8 lg:grid-cols-[1fr_1.1fr] lg:items-center">
            <div class="hidden lg:block">
                <h1 class="text-2xl font-bold text-gray-900">ساخت حساب رایگان</h1>
                <p class="mt-3 text-sm leading-7 text-gray-600">
                    بعد از ثبت‌نام، پیشخوان، صفحه چت و کلید API اختصاصی شما بلافاصله آماده می‌شود.
                </p>
                <ul class="mt-6 space-y-3 text-sm text-gray-600">
                    <?php foreach ([
                        '۱۰ درخواست رایگان در روز',
                        'دسترسی به همه دسته‌های مدل',
                        'کلید API استاندارد OpenAI',
                        'لاگ کامل درخواست‌ها',
                    ] as $item): ?>
                        <li class="flex items-center gap-2">
                            <span class="text-emerald-500"><?= \App\Support\View::capture('components/icon', ['name' => 'check', 'size' => 16]) ?></span>
                            <?= e($item) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <form method="post" action="<?= e(url('/register')) ?>" class="pb-card-pad space-y-4">
                <?= csrf_field() ?>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="pb-label" for="first_name">نام</label>
                        <input id="first_name" name="first_name" value="<?= e($old['first_name'] ?? '') ?>" class="<?= $field('first_name') ?>" required>
                        <?php if (isset($errors['first_name'])): ?><p class="mt-1.5 text-xs text-rose-600"><?= e($errors['first_name']) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <label class="pb-label" for="last_name">نام خانوادگی</label>
                        <input id="last_name" name="last_name" value="<?= e($old['last_name'] ?? '') ?>" class="<?= $field('last_name') ?>" required>
                        <?php if (isset($errors['last_name'])): ?><p class="mt-1.5 text-xs text-rose-600"><?= e($errors['last_name']) ?></p><?php endif; ?>
                    </div>
                </div>

                <div>
                    <label class="pb-label" for="mobile">شماره موبایل</label>
                    <input id="mobile" name="mobile" type="tel" inputmode="numeric" dir="ltr" placeholder="09123456789"
                           value="<?= e($old['mobile'] ?? '') ?>" class="<?= $field('mobile') ?> text-left" required>
                    <?php if (isset($errors['mobile'])): ?><p class="mt-1.5 text-xs text-rose-600"><?= e($errors['mobile']) ?></p><?php endif; ?>
                </div>

                <div>
                    <label class="pb-label" for="password">رمز عبور</label>
                    <input id="password" name="password" type="password" class="<?= $field('password') ?>" required>
                    <?php if (isset($errors['password'])): ?><p class="mt-1.5 text-xs text-rose-600"><?= e($errors['password']) ?></p><?php endif; ?>
                    <p class="mt-1.5 text-[11px] text-gray-400">حداقل ۸ کاراکتر؛ ترکیبی از حرف و عدد پیشنهاد می‌شود.</p>
                </div>

                <div>
                    <label class="pb-label" for="password_confirmation">تکرار رمز عبور</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="pb-input" required>
                </div>

                <button type="submit" class="pb-btn-primary w-full">ساخت حساب</button>

                <p class="text-center text-xs text-gray-500">
                    حساب دارید؟ <a class="pb-link" href="<?= e(url('/login')) ?>">وارد شوید</a>
                </p>
            </form>
        </div>
    </div>
</section>
