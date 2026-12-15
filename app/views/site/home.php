<?php
/**
 * صفحه اصلی تک‌صفحه‌ای معرفی سامانه
 * @var array<int, array<string, mixed>> $providers
 * @var array<int, array<string, mixed>> $categories
 * @var array<string, mixed> $plans
 * @var string $todayLabel
 * @var int $modelsCount
 * @var int $providersCount
 * @var int $categoriesCount
 * @var array<int, array{name:string, code:string, provider:string}> $marqueeModels
 * @var int $freeDailyLimit
 * @var bool $allowDirect
 * @var int|string $maxTokens
 * @var bool $showModels
 */
use App\Support\View;

$heroCategory = (string) ($categories[0]['slug'] ?? 'parsibit-auto');
$snippet = "curl " . url('/v1/chat/completions') . " \\\n"
    . "  -H \"Authorization: Bearer YOUR_API_KEY\" \\\n"
    . "  -H \"Content-Type: application/json\" \\\n"
    . "  -d '{\"model\":\"{$heroCategory}\",\"messages\":[{\"role\":\"user\",\"content\":\"سلام!\"}]}'";

$freeDaily = $freeDailyLimit > 0 ? fa_digits((string) $freeDailyLimit) : 'نامحدود';
$ctaUrl = is_admin() || \App\Support\Auth::check() ? '/panel' : '/register';
$ctaLabel = \App\Support\Auth::check() ? 'ورود به پنل' : 'شروع رایگان';

$heroChat = [
    [
        'q' => 'فرق پارسی‌بیت با بقیه چیه؟',
        'a' => 'یک کلید برای چند مدل؛ مسیریابی خودکار، تلاش مجدد و بدون تنظیمات پیچیده.',
    ],
    [
        'q' => 'می‌تونی برام کد پایتون بنویسی؟',
        'a' => 'بله؛ تابع، تست و توضیح خط‌به‌خط. فقط بگو خروجی مورد انتظارت چیه.',
    ],
    [
        'q' => 'برای تحلیل داده کدوم مدل بهتره؟',
        'a' => 'مدل استدلال و کدنویسی؛ در چت یا API مدل parsibit-smart را انتخاب کن.',
    ],
    [
        'q' => 'این متن رو برام خلاصه می‌کنی؟',
        'a' => 'متن را بفرست؛ خلاصه، نکات کلیدی و پیشنهاد ادامه را یک‌جا می‌گیری.',
    ],
    [
        'q' => 'چطور به API وصل بشم؟',
        'a' => 'از API من کلید بساز، Base URL را بگذار و مدل را parsibit-auto انتخاب کن.',
    ],
];
?>
<section class="relative overflow-hidden border-b border-gray-100 bg-[#eaf4ff]" data-hero-glow>
    <div class="absolute inset-0 pb-hero-glow"></div>
    <div class="pb-hero-mouse pointer-events-none absolute inset-0" data-hero-glow-layer></div>
    <div class="absolute -left-24 top-16 size-72 rounded-full bg-sky-100/60 blur-3xl"></div>
    <div class="absolute -right-16 bottom-0 size-64 rounded-full bg-brand-100/60 blur-3xl"></div>
    <div class="absolute inset-0 pb-grid-lines opacity-70"></div>

    <div class="pb-container relative py-14 sm:py-20">
        <div class="grid items-center gap-12 lg:grid-cols-[1.05fr_0.95fr]">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white/90 px-3 py-1.5 text-xs text-brand-700 shadow-sm">
                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                    چت رایگان + API سازگار با OpenAI
                </span>
                <h1 class="mt-5 text-3xl font-bold leading-tight text-black sm:text-4xl lg:text-5xl">
                    یک کلید،
                    <span class="bg-gradient-to-l from-brand-600 via-brand-500 to-sky-400 bg-clip-text text-transparent">همه مدل‌های هوش مصنوعی</span>
                </h1>
                <p class="mt-5 max-w-xl text-base leading-8 text-black">
                    بدون فیلتر، بدون کارت بانکی و بدون پیچیدگی. داخل پنل چت کن یا با یک کلید ساده،
                    مدل‌های آماده پارسی‌بیت را در برنامه‌ات صدا بزن.
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="<?= e(url($ctaUrl)) ?>" class="pb-btn-primary px-6">
                        <?= e($ctaLabel) ?>
                        <?= View::capture('components/icon', ['name' => 'arrow-left', 'size' => 17]) ?>
                    </a>
                    <a href="#api" class="pb-btn-ghost px-6">چطور به API وصل شوم؟</a>
                </div>

                <div class="mt-8 grid max-w-lg grid-cols-3 gap-3">
                    <div class="rounded-xl border border-gray-200 bg-white/80 p-3">
                        <p class="text-xl font-semibold text-black"><?= fa_digits((string) $modelsCount) ?></p>
                        <p class="mt-0.5 text-[10px] text-black">مدل فعال</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-white/80 p-3">
                        <p class="text-xl font-semibold text-black"><?= fa_digits((string) $categoriesCount) ?></p>
                        <p class="mt-0.5 text-[10px] text-black">مدل آماده</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-white/80 p-3">
                        <p class="text-xl font-semibold text-black"><?= $freeDaily ?></p>
                        <p class="mt-0.5 text-[10px] text-black">درخواست رایگان روزانه</p>
                    </div>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-md">
                <div class="absolute -inset-5 rounded-[2.25rem] bg-gradient-to-br from-white/80 via-brand-100/40 to-sky-100/20 blur-2xl"></div>
                <div class="relative overflow-hidden rounded-[1.75rem] border border-white/90 bg-white/95 shadow-[0_30px_80px_-38px_rgba(0,79,140,0.55)] ring-1 ring-black/5 backdrop-blur">
                    <div class="flex items-center justify-between border-b border-gray-100 bg-white/90 px-4 py-3.5">
                        <div class="flex items-center gap-2.5">
                            <span class="grid size-8 place-items-center rounded-xl bg-brand-500 text-[10px] font-semibold text-white shadow-sm">PB</span>
                            <div>
                                <p class="text-xs font-semibold text-black">چت پارسی‌بیت</p>
                                <p class="mt-0.5 flex items-center gap-1.5 text-[9px] text-black/50">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    آنلاین · آماده پاسخ
                                </p>
                            </div>
                        </div>
                        <span class="rounded-full border border-gray-200 bg-gray-50 px-2 py-1 text-[9px] text-black" dir="ltr"><?= e($heroCategory) ?></span>
                    </div>

                    <div class="relative bg-gradient-to-b from-white via-white to-brand-50/50">
                        <div class="pb-hero-chat-scroll h-[300px] overflow-y-auto px-4 py-5" data-hero-chat aria-hidden="true">
                            <div class="pb-hero-chat-messages flex min-h-full flex-col gap-2.5" data-hero-chat-messages>
                                <div class="pb-hero-bubble pb-hero-bubble--user">فرق پارسی‌بیت با بقیه چیه؟</div>
                                <div class="pb-hero-bubble pb-hero-bubble--assistant">یک کلید برای چند مدل؛ مسیریابی خودکار، تلاش مجدد و بدون تنظیمات پیچیده.</div>
                            </div>
                        </div>
                        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-10 bg-gradient-to-t from-white to-transparent"></div>
                    </div>

                    <div class="border-t border-gray-100 bg-white p-3">
                        <div class="flex items-center gap-2 rounded-xl border border-gray-200 bg-gray-50/50 px-3 py-2">
                            <span class="flex-1 text-[10px] text-black/40">پیامت را بنویس…</span>
                            <span class="grid size-8 place-items-center rounded-lg bg-brand-500 text-white">
                                <?= View::capture('components/icon', ['name' => 'arrow-left', 'size' => 15]) ?>
                            </span>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-[9px] text-black">
                            <span class="rounded-md bg-brand-50 px-2 py-1 text-brand-700">انتخاب مدل کنار ارسال</span>
                            <span>پاسخ استریم · SSE</span>
                        </div>
                    </div>
                </div>

                <div class="absolute -bottom-5 -left-2 rounded-2xl border border-gray-200 bg-white px-3 py-2 shadow-lg sm:-left-6">
                    <p class="text-[10px] text-black">کلید واحد، خروجی استاندارد</p>
                    <p dir="ltr" class="mt-0.5 text-left text-[10px] font-medium text-brand-700">OpenAI Compatible</p>
                </div>
            </div>
            <script type="application/json" data-hero-chat-data><?= json_encode($heroChat, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
        </div>

        <div class="relative mt-10 border-t border-white/70 pt-5" data-hero-marquee>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <p class="flex items-center gap-2 text-[11px] font-medium text-black">
                    <span class="size-1.5 rounded-full bg-brand-500"></span>
                    همه مدل‌های فعال، روی یک کلید
                </p>
                <p class="text-[10px] text-black/50">به‌روزرسانی خودکار از سبد مدل‌ها</p>
            </div>
            <?php if ($marqueeModels !== []): ?>
                <div class="pb-marquee">
                    <div class="pb-marquee-track">
                        <?php for ($set = 0; $set < 2; $set++): ?>
                            <div class="pb-marquee-group"<?= $set === 1 ? ' aria-hidden="true"' : '' ?>>
                                <?php foreach ($marqueeModels as $model): ?>
                                    <span class="pb-marquee-chip" title="<?= e($model['provider']) ?>">
                                        <span class="size-1.5 rounded-full bg-brand-400"></span>
                                        <span class="font-medium" dir="ltr"><?= e($model['name']) ?></span>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="border-b border-gray-100 bg-white">
    <div class="pb-container grid gap-3 py-5 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ([
            ['icon' => 'chat', 'title' => 'چت آماده در پنل', 'text' => 'بدون تنظیمات شروع کن'],
            ['icon' => 'key', 'title' => 'API با یک کلید', 'text' => 'سازگار با OpenAI SDK'],
            ['icon' => 'refresh', 'title' => 'تلاش خودکار', 'text' => 'اگر مدلی خطا داد، بعدی'],
            ['icon' => 'shield', 'title' => 'شروع رایگان', 'text' => 'بدون کارت بانکی'],
        ] as $item): ?>
            <div class="flex items-center gap-3 rounded-xl border border-gray-100 px-3 py-2.5">
                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-600">
                    <?= View::capture('components/icon', ['name' => $item['icon'], 'size' => 16]) ?>
                </span>
                <div>
                    <p class="text-[11px] font-medium text-black"><?= e($item['title']) ?></p>
                    <p class="text-[10px] text-black"><?= e($item['text']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section id="how" class="pb-section">
    <div class="pb-container">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-sm font-medium text-brand-600">در سه قدم</p>
            <h2 class="mt-2 text-2xl font-bold text-black sm:text-3xl">از صفر تا اولین پاسخ</h2>
            <p class="mt-3 text-sm leading-7 text-black">لازم نیست چیزی نصب کنی؛ همه‌چیز داخل پنل و با یک کلید انجام می‌شود.</p>
        </div>

        <div class="mt-10 grid gap-4 md:grid-cols-3">
            <?php foreach ([
                ['۱', 'حساب و کلید', 'ثبت‌نام کن و از صفحه API من یک کلید بساز. کلید را هر زمان می‌توانی دوباره ببینی.'],
                ['۲', 'انتخاب مدل', 'برای شروع یکی از مدل‌های آماده مثل ' . $heroCategory . ' را بردار؛ یا اگر دسترسی مستقیم فعال بود، کد مدل واقعی را بفرست.'],
                ['۳', 'ارسال درخواست', 'داخل چت پنل پیام بفرست یا همان درخواست را با cURL/Python به آدرس API بفرست.'],
            ] as $step): ?>
                <div class="pb-card relative p-6">
                    <span class="absolute left-5 top-5 grid size-8 place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700"><?= $step[0] ?></span>
                    <h3 class="mt-10 text-sm font-semibold text-black"><?= e($step[1]) ?></h3>
                    <p class="mt-2 text-xs leading-6 text-black"><?= e($step[2]) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="api" class="pb-section border-y border-gray-100 bg-gradient-to-b from-gray-50/80 to-white">
    <div class="pb-container grid items-center gap-10 lg:grid-cols-2">
        <div>
            <p class="text-sm font-medium text-brand-600">دو راه ساده</p>
            <h2 class="mt-2 text-2xl font-bold text-black sm:text-3xl">چت کن، یا از API استفاده کن</h2>
            <p class="mt-3 text-sm leading-7 text-black">
                هر دو از یک حساب و یک سهمیه استفاده می‌کنند. برای شروع سریع چت پنل را باز کن؛
                برای اتصال به برنامه، کلید API بساز.
            </p>

            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                <div class="rounded-2xl border border-brand-200 bg-white p-4">
                    <span class="grid size-9 place-items-center rounded-xl bg-brand-50 text-brand-600">
                        <?= View::capture('components/icon', ['name' => 'chat', 'size' => 18]) ?>
                    </span>
                    <h3 class="mt-3 text-sm font-semibold text-black">چت آماده</h3>
                    <p class="mt-1 text-[11px] leading-6 text-black">مدل را کنار کادر پیام انتخاب کن و گفتگو کن. تاریخچه در مرورگر می‌ماند.</p>
                    <a href="<?= e(url('/panel/chat')) ?>" class="mt-3 inline-flex text-[11px] text-brand-600 hover:text-brand-700">رفتن به چت ←</a>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-4">
                    <span class="grid size-9 place-items-center rounded-xl bg-gray-100 text-black">
                        <?= View::capture('components/icon', ['name' => 'code', 'size' => 18]) ?>
                    </span>
                    <h3 class="mt-3 text-sm font-semibold text-black">API سازگار</h3>
                    <p class="mt-1 text-[11px] leading-6 text-black">همان ساختار OpenAI؛ فقط Base URL و کلید را عوض کن.</p>
                    <a href="<?= e(url('/panel/api')) ?>" class="mt-3 inline-flex text-[11px] text-brand-600 hover:text-brand-700">راهنمای API ←</a>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-2 text-[10px] text-black">
                <span class="pb-chip">خروجی JSON</span>
                <span class="pb-chip">استریم SSE</span>
                <span class="pb-chip">حداکثر <?= fa_digits((string) $maxTokens) ?> توکن خروجی</span>
                <?php if ($allowDirect): ?><span class="pb-chip-brand">دسترسی مستقیم فعال</span><?php endif; ?>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-4 py-3">
                <div class="flex items-center gap-1.5">
                    <span class="size-2.5 rounded-full bg-rose-300"></span>
                    <span class="size-2.5 rounded-full bg-amber-300"></span>
                    <span class="size-2.5 rounded-full bg-emerald-300"></span>
                </div>
                <span class="text-[11px] text-black">POST /v1/chat/completions</span>
            </div>
            <pre dir="ltr" class="overflow-x-auto px-4 py-4 text-left text-[11px] leading-6 text-black"><code id="hero-snippet"><?= e($snippet) ?></code></pre>
            <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-4 py-3">
                <p class="text-[11px] leading-5 text-black">یک کلید برای همه مدل‌ها</p>
                <button type="button" class="pb-btn-soft !rounded-lg !px-3 !py-1.5 text-xs" data-copy-target="hero-snippet">کپی</button>
            </div>
        </div>
    </div>
</section>

<?php if ($showModels && $categories !== []): ?>
<section id="models" class="pb-section">
    <div class="pb-container">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-brand-600">مدل‌های آماده</p>
                <h2 class="mt-2 text-2xl font-bold text-black sm:text-3xl">دسته‌ها؛ بدون درگیر شدن با نام مدل‌ها</h2>
                <p class="mt-3 max-w-2xl text-sm leading-7 text-black">
                    هر دسته یک «مدل مجازی» است که خودش بین مدل‌های واقعی به ترتیب اولویت می‌گردد.
                    اگر یکی خطا بدهد، بعدی را امتحان می‌کند.
                </p>
            </div>
            <a href="<?= e(url('/panel/chat')) ?>" class="pb-btn-ghost text-xs">امتحان در چت</a>
        </div>

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($categories as $category): ?>
                <article class="pb-card flex h-full flex-col p-5 transition hover:border-brand-200 hover:shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-black"><?= e($category['name_fa']) ?></h3>
                            <code dir="ltr" class="mt-1 inline-block text-[10px] text-brand-700"><?= e($category['slug']) ?></code>
                        </div>
                        <span class="rounded-lg bg-brand-50 px-2 py-1 text-[10px] text-brand-700"><?= fa_digits((string) count($category['models'])) ?> مدل</span>
                    </div>
                    <p class="mt-3 flex-1 text-xs leading-6 text-black"><?= e($category['description'] ?: 'انتخاب خودکار از بین مدل‌های سالم این دسته') ?></p>
                    <div class="mt-3 flex flex-wrap gap-1">
                        <?php foreach (array_slice($category['models'], 0, 2) as $model): ?>
                            <span dir="ltr" class="truncate rounded-md bg-gray-50 px-1.5 py-0.5 text-[9px] text-black"><?= e($model['model_code']) ?></span>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($providers !== []): ?>
            <div class="mt-12 flex items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-brand-600">پشت صحنه</p>
                    <h3 class="mt-1 text-xl font-bold text-black">سرویس‌دهنده‌های متصل</h3>
                </div>
                <span class="text-[11px] text-black"><?= fa_digits((string) $providersCount) ?> سرویس‌دهنده فعال</span>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($providers as $provider): ?>
                    <div class="rounded-xl border border-gray-200 bg-white p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-xs font-semibold text-black"><?= e($provider['name_fa']) ?></h4>
                            <span class="text-[10px] text-black"><?= fa_digits((string) count($provider['models'])) ?> مدل</span>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1">
                            <?php foreach (array_slice($provider['models'], 0, 3) as $model): ?>
                                <span dir="ltr" class="max-w-full truncate rounded bg-gray-50 px-1.5 py-0.5 text-[9px] text-black"><?= e($model['model_code']) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<section id="why" class="pb-section border-y border-gray-100 bg-gray-50/60">
    <div class="pb-container">
        <div class="max-w-2xl">
            <p class="text-sm font-medium text-brand-600">چرا پارسی‌بیت؟</p>
            <h2 class="mt-2 text-2xl font-bold text-black sm:text-3xl">ساده برای شروع، پایدار در استفاده</h2>
            <p class="mt-3 text-sm leading-7 text-black">
                به‌جای ساختن حساب در چند سرویس و مدیریت چند کلید، یک حساب و یک کلید داشته باش.
            </p>
        </div>

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <?php
            $features = [
                ['icon' => 'key', 'title' => 'یک کلید برای همه', 'text' => 'بین مدل‌ها جابه‌جا شو بدون اینکه کلید سرویس‌دهنده‌ها را عوض کنی.'],
                ['icon' => 'chat', 'title' => 'آماده استفاده', 'text' => 'چت داخل پنل و API استاندارد، هر دو از همان حساب و سهمیه.'],
                ['icon' => 'refresh', 'title' => 'تلاش مجدد خودکار', 'text' => 'اگر مدل یا کلیدی خطا بدهد، درخواست روی گزینه بعدی امتحان می‌شود.'],
                ['icon' => 'shield', 'title' => 'بدون فیلترشکن', 'text' => 'دسترسی از ایران، بدون تنظیمات شبکه و بدون کارت بانکی برای شروع.'],
            ];
            ?>
            <?php foreach ($features as $feature): ?>
                <div class="pb-card p-5">
                    <span class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-600">
                        <?= View::capture('components/icon', ['name' => $feature['icon'], 'size' => 20]) ?>
                    </span>
                    <h3 class="mt-4 text-sm font-semibold text-black"><?= e($feature['title']) ?></h3>
                    <p class="mt-2 text-xs leading-6 text-black"><?= e($feature['text']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="pricing" class="pb-section">
    <div class="pb-container">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-sm font-medium text-brand-600">تعرفه</p>
            <h2 class="mt-2 text-2xl font-bold text-black sm:text-3xl">ساده و شفاف</h2>
            <p class="mt-3 text-sm leading-7 text-black">شروع رایگان است؛ اگر بیشتر خواستی، طرح ماهانه را بردار.</p>
        </div>

        <div class="mx-auto mt-10 grid max-w-4xl gap-5 md:grid-cols-2">
            <?php foreach ($plans as $plan): ?>
                <?php $featured = !empty($plan['featured']); ?>
                <div class="<?= $featured ? 'relative rounded-2xl border-2 border-brand-500 bg-white p-6 shadow-sm' : 'rounded-2xl border border-gray-200 bg-white p-6' ?>">
                    <?php if ($featured): ?>
                        <span class="absolute -top-3 right-6 rounded-full bg-brand-500 px-3 py-1 text-[10px] text-white">پیشنهاد ما</span>
                    <?php endif; ?>
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-black"><?= e($plan['title']) ?></h3>
                            <p class="mt-1 text-xs text-black"><?= e($plan['period'] ?? '') ?></p>
                        </div>
                    </div>

                    <p class="mt-5 text-2xl font-bold text-black"><?= e($plan['price_label']) ?></p>
                    <p class="mt-2 text-sm text-brand-600"><?= e($plan['daily_label']) ?></p>

                    <ul class="mt-5 space-y-2.5 border-t border-gray-100 pt-5 text-sm text-black">
                        <?php foreach ((array) $plan['features'] as $feature): ?>
                            <li class="flex items-start gap-2">
                                <span class="mt-1 text-emerald-500"><?= View::capture('components/icon', ['name' => 'check', 'size' => 16]) ?></span>
                                <?= e($feature) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <a href="<?= e(url($ctaUrl)) ?>" class="<?= $featured ? 'pb-btn-primary mt-6 w-full' : 'pb-btn-ghost mt-6 w-full' ?>">
                        <?= e($ctaLabel) ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="pb-section border-y border-gray-100 bg-gradient-to-l from-brand-600 to-brand-500">
    <div class="pb-container flex flex-col items-center justify-between gap-5 text-center sm:flex-row sm:text-right">
        <div>
            <h2 class="text-xl font-bold text-white sm:text-2xl">اولین پیامت را همین حالا بفرست</h2>
            <p class="mt-2 text-sm text-white/85">ثبت‌نام سریع؛ کلید API آماده؛ بدون نصب و بدون تنظیمات اضافه.</p>
        </div>
        <a href="<?= e(url($ctaUrl)) ?>" class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-6 py-3 text-sm font-medium text-brand-700 transition hover:bg-brand-50">
            <?= e($ctaLabel) ?>
            <?= View::capture('components/icon', ['name' => 'arrow-left', 'size' => 16]) ?>
        </a>
    </div>
</section>

<section id="about" class="pb-section">
    <div class="pb-container grid gap-10 lg:grid-cols-[1.1fr_0.9fr]">
        <div>
            <p class="text-sm font-medium text-brand-600">درباره ما</p>
            <h2 class="mt-2 text-2xl font-bold text-black sm:text-3xl">درباره هوش مصنوعی پارسی بیت</h2>
            <div class="mt-4 space-y-4 text-sm leading-8 text-black">
                <p>
                    شرکت پارسی بیت از سال <?= fa_digits('1395') ?> تجربه همکاری با شرکت‌های بزرگ ایرانی را داشته است.
                    در سال <?= fa_digits('1405') ?> با توجه به فراگیری هوش مصنوعی، API و چت هوش مصنوعی پارسی بیت را راه‌اندازی کردیم.
                </p>
                <p>
                    هدف ما ساده‌سازی دسترسی تیم‌ها و محصولات ایرانی به مدل‌های پیشرو جهان است؛
                    با یک کلید، چند مدل آماده، مسیریابی خودکار و پنلی که همه‌چیز را قابل‌فهم نشان می‌دهد.
                </p>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-gray-50/60 p-6">
            <h3 class="text-sm font-semibold text-black">اصول کاری ما</h3>
            <ul class="mt-4 space-y-3 text-sm text-black">
                <?php foreach ([
                    'شفافیت در مصرف و سهمیه',
                    'پایداری با مسیریابی خودکار و تلاش مجدد',
                    'حریم خصوصی و عدم استفاده از داده شما برای آموزش',
                    'پشتیبانی فارسی و مستندات ساده',
                ] as $item): ?>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 text-brand-500"><?= View::capture('components/icon', ['name' => 'check', 'size' => 16]) ?></span>
                        <?= e($item) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="mt-6 text-xs text-black">آخرین به‌روزرسانی این صفحه: <?= e($todayLabel) ?></p>
        </div>
    </div>
</section>
