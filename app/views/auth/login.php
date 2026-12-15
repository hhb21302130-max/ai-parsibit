<?php
/**
 * ورود و ثبت‌نام یکپارچه
 * @var string $step @var string $mobile @var bool $exists @var bool $registrationOpen
 * @var string $next @var array<string, mixed> $old @var array<string, string> $errors
 */
$old = $old ?? [];
$errors = $errors ?? [];
$step = in_array($step ?? 'mobile', ['mobile', 'password', 'register'], true) ? $step : 'mobile';
$mobile = (string) ($mobile ?? '');
$next = (string) ($next ?? '');
$registrationOpen = (bool) ($registrationOpen ?? true);
$nextQuery = $next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')
    ? '?next=' . urlencode($next)
    : '';
$action = url('/login') . $nextQuery;
$changeUrl = url('/login') . $nextQuery;
$inputClass = static fn (string $key): string => 'pb-input' . (isset($errors[$key]) ? ' is-invalid' : '');
?>
<section class="relative overflow-hidden border-b border-gray-100 bg-[#f6faff] py-12 sm:py-16">
    <div class="pointer-events-none absolute inset-0 pb-grid-lines opacity-30"></div>

    <div class="pb-container relative">
        <div class="mx-auto grid max-w-4xl gap-8 lg:grid-cols-[0.85fr_1.15fr] lg:items-center">
            <div class="hidden lg:block">
                <p class="text-xs font-medium text-brand-600">یک حساب برای همه</p>
                <h1 class="mt-3 text-2xl font-bold leading-relaxed text-black sm:text-3xl">
                    ورود یا ساخت حساب،
                    <span class="block text-brand-700">هر دو در یک قدم</span>
                </h1>
                <p class="mt-3 text-sm leading-7 text-black">
                    اول شماره موبایل را وارد کن؛ اگر حساب داشته باشی رمز را می‌پرسیم و اگر تازه باشی مشخصات را کامل می‌کنی.
                </p>
                <ul class="mt-6 space-y-3 text-sm text-black">
                    <?php foreach ([
                        '۱۰ درخواست رایگان در روز',
                        'یک کلید API سازگار با OpenAI',
                        'دسترسی به همه مدل‌های آماده پارسی‌بیت',
                    ] as $item): ?>
                        <li class="flex items-center gap-2">
                            <span class="text-emerald-600"><?= \App\Support\View::capture('components/icon', ['name' => 'check', 'size' => 16]) ?></span>
                            <?= e($item) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="pb-card p-5 sm:p-7">
                <div class="mb-5 flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600">
                        <?= \App\Support\View::capture('components/icon', ['name' => 'user', 'size' => 20]) ?>
                    </span>
                    <div>
                        <h2 class="text-lg font-semibold text-black">
                            <?= $step === 'mobile' ? 'ورود یا ثبت‌نام' : ($step === 'password' ? 'رمز عبور را وارد کن' : 'تکمیل ثبت‌نام') ?>
                        </h2>
                        <p class="mt-1 text-[11px] leading-6 text-black">
                            <?php if ($step === 'mobile'): ?>
                                برای شروع، شماره موبایل ۱۱ رقمی خودت را وارد کن.
                            <?php elseif ($step === 'password'): ?>
                                این شماره قبلاً ثبت شده است؛ رمز عبورت را وارد کن.
                            <?php else: ?>
                                این شماره جدید است؛ نام و رمز عبور را کامل کن.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <?php if (!$registrationOpen && $step === 'mobile'): ?>
                    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-[11px] leading-6 text-black">
                        <b>ثبت‌نام کاربر جدید فعلاً بسته است.</b> اگر از قبل حساب دارید، شماره و رمز خود را وارد کنید.
                    </div>
                <?php endif; ?>

                <?php if ($step === 'mobile'): ?>
                    <form method="post" action="<?= e($action) ?>" class="space-y-4" novalidate data-auth-mobile-form>
                        <?= csrf_field() ?>
                        <input type="hidden" name="step" value="identify">

                        <div>
                            <label class="pb-label" for="mobile">شماره موبایل</label>
                            <input id="mobile" name="mobile" type="tel" inputmode="numeric" autocomplete="username"
                                   maxlength="11" autofocus dir="ltr"
                                   value="<?= e($mobile !== '' ? $mobile : (string) ($old['mobile'] ?? '')) ?>"
                                   class="<?= $inputClass('mobile') ?> text-left"
                                   data-auth-mobile-input aria-describedby="mobile-help"
                                   <?= isset($errors['mobile']) ? 'aria-invalid="true"' : '' ?> required>
                            <p data-auth-mobile-error aria-live="polite" <?= isset($errors['mobile']) ? '' : 'hidden' ?>
                               class="mt-1.5 text-[11px] text-rose-600"><?= e($errors['mobile'] ?? '') ?></p>
                            <p id="mobile-help" class="mt-1.5 text-[10px] leading-5 text-black/50">
                                شماره موبایل ۱۱ رقمی را وارد کن.
                            </p>
                        </div>

                        <button type="submit" class="pb-btn-primary w-full">ادامه</button>
                    </form>
                <?php elseif ($step === 'password'): ?>
                    <form method="post" action="<?= e($action) ?>" class="space-y-4" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="step" value="login">
                        <input type="hidden" name="mobile" value="<?= e($mobile) ?>">

                        <div class="flex items-center justify-between gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5">
                            <span class="text-[10px] text-black/50">شماره موبایل</span>
                            <span class="flex items-center gap-2">
                                <bdi dir="ltr" class="text-xs font-medium text-black"><?= e($mobile) ?></bdi>
                                <a href="<?= e($changeUrl) ?>" class="pb-link text-[10px]">تغییر</a>
                            </span>
                        </div>

                        <div>
                            <label class="pb-label" for="password">رمز عبور</label>
                            <input id="password" name="password" type="password" autocomplete="current-password" autofocus
                                   class="<?= $inputClass('password') ?>"
                                   <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?> required>
                            <?php if (isset($errors['password'])): ?>
                                <p class="mt-1.5 text-[11px] text-rose-600"><?= e($errors['password']) ?></p>
                            <?php endif; ?>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2 text-xs text-black">
                            <input type="checkbox" name="remember" value="1" checked
                                   class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                            مرا به خاطر بسپار (۳۰ روز)
                        </label>

                        <button type="submit" class="pb-btn-primary w-full">ورود به حساب</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="<?= e($action) ?>" class="space-y-4" novalidate data-auth-register>
                        <?= csrf_field() ?>
                        <input type="hidden" name="step" value="register">
                        <input type="hidden" name="mobile" value="<?= e($mobile) ?>">

                        <div class="flex items-center justify-between gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5">
                            <span class="text-[10px] text-black/50">شماره موبایل</span>
                            <span class="flex items-center gap-2">
                                <bdi dir="ltr" class="text-xs font-medium text-black"><?= e($mobile) ?></bdi>
                                <a href="<?= e($changeUrl) ?>" class="pb-link text-[10px]">تغییر</a>
                            </span>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="pb-label" for="first_name">نام</label>
                                <input id="first_name" name="first_name" autocomplete="given-name" autofocus
                                       value="<?= e((string) ($old['first_name'] ?? '')) ?>" class="<?= $inputClass('first_name') ?>" required>
                                <?php if (isset($errors['first_name'])): ?>
                                    <p class="mt-1.5 text-[11px] text-rose-600"><?= e($errors['first_name']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label class="pb-label" for="last_name">نام خانوادگی</label>
                                <input id="last_name" name="last_name" autocomplete="family-name"
                                       value="<?= e((string) ($old['last_name'] ?? '')) ?>" class="<?= $inputClass('last_name') ?>" required>
                                <?php if (isset($errors['last_name'])): ?>
                                    <p class="mt-1.5 text-[11px] text-rose-600"><?= e($errors['last_name']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div>
                            <label class="pb-label" for="password">رمز عبور</label>
                            <input id="password" name="password" type="password" autocomplete="new-password"
                                   class="<?= $inputClass('password') ?>" data-password-input
                                   aria-describedby="password-strength password-rules"
                                   <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?> required>
                            <?php if (isset($errors['password'])): ?>
                                <p class="mt-1.5 text-[11px] text-rose-600"><?= e($errors['password']) ?></p>
                            <?php endif; ?>

                            <div id="password-strength" class="mt-2 flex gap-1" aria-hidden="true" data-password-strength>
                                <span class="pb-password-bar" data-password-bar></span>
                                <span class="pb-password-bar" data-password-bar></span>
                                <span class="pb-password-bar" data-password-bar></span>
                            </div>
                            <div class="mt-1.5 flex items-center justify-between gap-2">
                                <span class="text-[10px] font-medium text-black/50" data-password-label>قدرت رمز</span>
                                <span class="text-[10px] text-black/50">حداقل ۸ کاراکتر</span>
                            </div>
                            <ul id="password-rules" class="mt-2 grid gap-1 text-[10px] sm:grid-cols-2">
                                <li class="pb-auth-rule" data-password-rule="length">حداقل ۸ کاراکتر</li>
                                <li class="pb-auth-rule" data-password-rule="upper">حرف بزرگ انگلیسی</li>
                                <li class="pb-auth-rule" data-password-rule="lower">حرف کوچک انگلیسی</li>
                                <li class="pb-auth-rule" data-password-rule="special">کاراکتر ویژه</li>
                            </ul>
                        </div>

                        <div>
                            <label class="pb-label" for="password_confirmation">تکرار رمز عبور</label>
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                   autocomplete="new-password" class="pb-input" data-password-confirm required>
                        </div>

                        <button type="submit" class="pb-btn-primary w-full" data-register-submit>ساخت حساب</button>
                        <p class="text-center text-[10px] leading-5 text-black/50">
                            رمز ضعیف اجازه ثبت‌نام نمی‌دهد؛ ترکیب حروف بزرگ، کوچک و کاراکتر ویژه لازم است.
                        </p>
                    </form>
                <?php endif; ?>

                <p class="mt-5 text-center text-[10px] leading-5 text-black/50">
                    ورود یا ثبت‌نام به معنی پذیرش قوانین استفاده منصفانه است.
                </p>
            </div>
        </div>
    </div>
</section>
