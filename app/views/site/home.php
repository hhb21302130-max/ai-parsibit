<?php
/**
 * صفحه اصلی تک‌صفحه‌ای معرفی سامانه
 * @var array<int, array<string, mixed>> $providers
 * @var array<int, array<string, mixed>> $categories
 * @var array<string, mixed> $plans
 * @var string $todayLabel
 * @var int $modelsCount
 * @var int $providersCount
 */
use App\Support\View;

$snippet = "curl " . url('/v1/chat/completions') . " \\\n"
    . "  -H \"Authorization: Bearer YOUR_API_KEY\" \\\n"
    . "  -H \"Content-Type: application/json\" \\\n"
    . "  -d '{\"model\":\"parsibit-auto\",\"messages\":[{\"role\":\"user\",\"content\":\"سلام!\"}]}'";
?>
<section class="relative overflow-hidden border-b border-gray-100">
    <div class="absolute inset-0 pb-hero-glow"></div>
    <div class="absolute inset-0 pb-grid-lines opacity-40"></div>
    <div class="pb-container relative py-14 sm:py-20">
        <div class="grid items-center gap-10 lg:grid-cols-2">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white px-3 py-1.5 text-xs text-brand-700">
                    <span class="size-1.5 rounded-full bg-brand-500"></span>
                    API رایگان هوش مصنوعی پارسی بیت
                </span>
                <h1 class="mt-5 text-3xl font-bold leading-tight text-gray-900 sm:text-4xl lg:text-5xl">
                    یک کلید، همه مدل‌های
                    <span class="text-brand-500">هوش مصنوعی</span>
                    جهان
                </h1>
                <p class="mt-4 max-w-xl text-base leading-8 text-gray-600">
                    با یک اندپوینت سازگار با OpenAI به بهترین مدل‌های هوش مصنوعی دنیا وصل شوید؛
                    بدون فیلتر، بدون پیچیدگی و با مسیریابی هوشمند میان سرویس‌دهنده‌ها.
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="<?= e(url(is_admin() ? '/panel' : '/register')) ?>" class="pb-btn-primary px-6">ورود و ثبت‌نام</a>
                    <a href="#pricing" class="pb-btn-ghost px-6">مشاهده تعرفه‌ها</a>
                </div>

                <dl class="mt-8 grid max-w-md grid-cols-3 gap-4 border-t border-gray-200 pt-6 text-sm">
                    <div>
                        <dt class="text-gray-500">مدل فعال</dt>
                        <dd class="mt-1 text-xl font-semibold text-gray-900"><?= fa_digits((string) max(0, $modelsCount)) ?></dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">سرویس‌دهنده</dt>
                        <dd class="mt-1 text-xl font-semibold text-gray-900"><?= fa_digits((string) max(0, $providersCount)) ?></dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">امروز</dt>
                        <dd class="mt-1 text-sm font-medium leading-7 text-gray-900"><?= e($todayLabel) ?></dd>
                    </div>
                </dl>
            </div>

            <div class="relative">
                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <span class="size-2.5 rounded-full bg-rose-300"></span>
                            <span class="size-2.5 rounded-full bg-amber-300"></span>
                            <span class="size-2.5 rounded-full bg-emerald-300"></span>
                        </div>
                        <span class="text-[11px] text-gray-500">POST /v1/chat/completions</span>
                    </div>
                    <pre dir="ltr" class="overflow-x-auto px-4 py-4 text-left text-[12px] leading-6 text-gray-700"><code id="hero-snippet"><?= e($snippet) ?></code></pre>
                    <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-4 py-3">
                        <p class="text-[11px] leading-5 text-gray-500">خروجی استاندارد OpenAI · استریم SSE · تاریخ شمسی در پنل</p>
                        <button type="button" class="pb-btn-soft !rounded-lg !px-3 !py-1.5 text-xs" data-copy-target="hero-snippet">کپی</button>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3">
                    <?php foreach (array_slice($categories, 0, 2) as $category): ?>
                        <div class="rounded-xl border border-gray-200 bg-white p-3">
                            <p class="text-xs font-medium text-gray-900"><?= e($category['name_fa']) ?></p>
                            <p dir="ltr" class="mt-1 text-left text-[11px] text-gray-400"><?= e($category['slug']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="models" class="pb-section">
    <div class="pb-container">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-brand-600">مدل‌های موجود</p>
                <h2 class="mt-2 text-2xl font-bold text-gray-900 sm:text-3xl">سایت‌هایی که به آن‌ها متصل هستیم</h2>
                <p class="mt-3 max-w-2xl text-sm leading-7 text-gray-600">
                    هر سرویس‌دهنده با کلید اختصاصی خودش ثبت شده است. شما فقط یک کلید از پارسی بیت می‌گیرید و
                    سیستم به صورت خودکار بهترین مدل سالم را انتخاب می‌کند.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($categories as $category): ?>
                    <span class="pb-chip-brand" dir="ltr"><?= e($category['slug']) ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($providers === []): ?>
            <div class="pb-empty mt-8">هنوز سرویس‌دهنده‌ای ثبت نشده است.</div>
        <?php else: ?>
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($providers as $provider): ?>
                    <article class="pb-card flex h-full flex-col p-5 transition hover:border-brand-200">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900"><?= e($provider['name_fa']) ?></h3>
                                <p dir="ltr" class="mt-1 text-left text-[11px] text-gray-400"><?= e($provider['slug']) ?></p>
                            </div>
                            <span class="rounded-lg bg-brand-50 px-2 py-1 text-[11px] text-brand-700">
                                <?= fa_digits((string) count($provider['models'])) ?> مدل
                            </span>
                        </div>

                        <ul class="mt-4 flex-1 space-y-2">
                            <?php foreach (array_slice($provider['models'], 0, 5) as $model): ?>
                                <li class="flex items-center justify-between gap-2 border-b border-dashed border-gray-100 pb-2 last:border-0 last:pb-0">
                                    <span class="truncate text-xs text-gray-700"><?= e($model['display_name_fa'] !== '' ? $model['display_name_fa'] : $model['display_name']) ?></span>
                                    <span dir="ltr" class="truncate text-left text-[10px] text-gray-400"><?= e($model['model_code']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <?php if (!empty($provider['site_url'])): ?>
                            <a href="<?= e($provider['site_url']) ?>" target="_blank" rel="noopener nofollow"
                               class="mt-4 inline-flex items-center gap-1 text-xs text-brand-600 transition hover:text-brand-700">
                                مشاهده سایت سرویس‌دهنده
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 17 17 7M9 7h8v8"/></svg>
                            </a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section id="why" class="pb-section border-y border-gray-100 bg-gray-50/60">
    <div class="pb-container">
        <div class="max-w-2xl">
            <p class="text-sm font-medium text-brand-600">مزیت‌ها</p>
            <h2 class="mt-2 text-2xl font-bold text-gray-900 sm:text-3xl">چرا API هوش مصنوعی پارسی بیت؟</h2>
            <p class="mt-3 text-sm leading-7 text-gray-600">
                یک لایه پایدار و ساده روی بهترین سرویس‌دهنده‌های جهان؛ با مسیریابی خودکار، تلاش مجدد و کنترل سلامت کلیدها.
            </p>
        </div>

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <?php
            $features = [
                ['icon' => 'bolt', 'title' => 'سرعت پاسخ‌دهی بالا', 'text' => 'انتخاب مدل‌های سریع در خط اول مسیریابی و استریم لحظه‌ای پاسخ‌ها.'],
                ['icon' => 'check', 'title' => 'دقت پاسخ‌دهی', 'text' => 'استفاده از مدل‌های پیشرو و انتخاب هوشمند بر اساس نوع درخواست.'],
                ['icon' => 'layers', 'title' => 'ترکیب بهترین مدل‌های دنیا', 'text' => 'دسترسی هم‌زمان به Gemini، Llama، Mistral، Command و مدل‌های تخصصی.'],
                ['icon' => 'shield', 'title' => 'دسترسی آسان بدون فیلتر', 'text' => 'کلید واحد، بدون نیاز به تحریم‌شکن و بدون تنظیمات پیچیده شبکه.'],
            ];
            ?>
            <?php foreach ($features as $feature): ?>
                <div class="pb-card p-5">
                    <span class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-600">
                        <?= View::capture('components/icon', ['name' => $feature['icon'], 'size' => 20]) ?>
                    </span>
                    <h3 class="mt-4 text-sm font-semibold text-gray-900"><?= e($feature['title']) ?></h3>
                    <p class="mt-2 text-xs leading-6 text-gray-500"><?= e($feature['text']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="pricing" class="pb-section">
    <div class="pb-container">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-sm font-medium text-brand-600">تعرفه</p>
            <h2 class="mt-2 text-2xl font-bold text-gray-900 sm:text-3xl">ساده و شفاف</h2>
            <p class="mt-3 text-sm leading-7 text-gray-600">شروع رایگان، ارتقای آسان. همه تاریخ‌های صورت‌حساب شمسی است.</p>
        </div>

        <div class="mx-auto mt-10 grid max-w-4xl gap-5 md:grid-cols-2">
            <?php foreach ($plans as $plan): ?>
                <?php $featured = !empty($plan['featured']); ?>
                <div class="<?= $featured ? 'rounded-2xl border-2 border-brand-500 bg-white p-6 shadow-sm' : 'rounded-2xl border border-gray-200 bg-white p-6' ?>">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900"><?= e($plan['title']) ?></h3>
                            <p class="mt-1 text-xs text-gray-500"><?= e($plan['period'] ?? '') ?></p>
                        </div>
                        <?php if ($featured): ?>
                            <span class="rounded-full bg-brand-500 px-2.5 py-1 text-[11px] text-white">پیشنهاد ما</span>
                        <?php endif; ?>
                    </div>

                    <p class="mt-5 text-2xl font-bold text-gray-900"><?= e($plan['price_label']) ?></p>
                    <p class="mt-2 text-sm text-brand-600"><?= e($plan['daily_label']) ?></p>

                    <ul class="mt-5 space-y-2.5 border-t border-gray-100 pt-5 text-sm text-gray-600">
                        <?php foreach ((array) $plan['features'] as $feature): ?>
                            <li class="flex items-start gap-2">
                                <span class="mt-1 text-emerald-500"><?= View::capture('components/icon', ['name' => 'check', 'size' => 16]) ?></span>
                                <?= e($feature) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <a href="<?= e(url('/register')) ?>" class="<?= $featured ? 'pb-btn-primary mt-6 w-full' : 'pb-btn-ghost mt-6 w-full' ?>">
                        شروع کنید
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="pb-section border-y border-gray-100 bg-brand-500">
    <div class="pb-container flex flex-col items-center justify-between gap-5 text-center sm:flex-row sm:text-right">
        <div>
            <h2 class="text-xl font-bold text-white sm:text-2xl">همین امروز اولین درخواست خود را بفرستید</h2>
            <p class="mt-2 text-sm text-white/85">ثبت‌نام در کمتر از یک دقیقه؛ کلید API بلافاصله ساخته می‌شود.</p>
        </div>
        <a href="<?= e(url('/register')) ?>" class="inline-flex items-center justify-center rounded-xl bg-white px-6 py-3 text-sm font-medium text-brand-700 transition hover:bg-brand-50">
            ساخت حساب رایگان
        </a>
    </div>
</section>

<section id="about" class="pb-section">
    <div class="pb-container grid gap-10 lg:grid-cols-[1.1fr_0.9fr]">
        <div>
            <p class="text-sm font-medium text-brand-600">درباره ما</p>
            <h2 class="mt-2 text-2xl font-bold text-gray-900 sm:text-3xl">درباره هوش مصنوعی پارسی بیت</h2>
            <div class="mt-4 space-y-4 text-sm leading-8 text-gray-600">
                <p>
                    شرکت پارسی بیت از سال <?= fa_digits('1395') ?> تجربه همکاری با شرکت‌های بزرگ ایرانی را داشته است.
                    در سال <?= fa_digits('1405') ?> با توجه به فراگیری هوش مصنوعی، بر آن شدیم تا
                    API هوش مصنوعی پارسی بیت را راه‌اندازی کنیم.
                </p>
                <p>
                    هدف ما ساده‌سازی دسترسی تیم‌ها و محصولات ایرانی به مدل‌های پیشرو جهان است؛ با یک کلید،
                    صورتحساب شفاف و پایداری بالا. در این مسیر همه داده‌ها و تاریخ‌ها بر اساس تقویم شمسی
                    و ساعت تهران ثبت و نمایش داده می‌شوند.
                </p>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-gray-50/60 p-6">
            <h3 class="text-sm font-semibold text-gray-900">اصول کاری ما</h3>
            <ul class="mt-4 space-y-3 text-sm text-gray-600">
                <?php foreach ([
                    'شفافیت در مصرف و سهمیه',
                    'پایداری با مسیریابی خودکار و تلاش مجدد',
                    'حریم خصوصی و عدم استفاده از داده شما برای آموزش',
                    'پشتیبانی فارسی و مستندات کامل',
                ] as $item): ?>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 text-brand-500"><?= View::capture('components/icon', ['name' => 'check', 'size' => 16]) ?></span>
                        <?= e($item) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="mt-6 text-xs text-gray-500">آخرین به‌روزرسانی این صفحه: <?= e($todayLabel) ?></p>
        </div>
    </div>
</section>
