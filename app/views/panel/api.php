<?php
/**
 * API من: کلیدها، راهنمای ساده، مدل‌های مجازی و مستقیم، نمونه کد
 * @var array<int, array<string, mixed>> $tokens
 * @var array<int, array<string, mixed>> $categories
 * @var array<int, array<string, mixed>> $directModels
 * @var string $baseUrl
 * @var int|null $apiLimit
 * @var int $apiUsed
 * @var array<int, array<string, mixed>> $recentLogs
 * @var int|string $maxTokens
 * @var bool $allowDirect
 * @var int $maxInput
 */
use App\Support\View;

$firstCategory = (string) ($categories[0]['slug'] ?? 'parsibit-auto');
$firstDirect = (string) ($directModels[0]['model_code'] ?? 'openai/gpt-oss-120b');
$firstDirectName = (string) ($directModels[0]['display_name_fa'] ?? $firstDirect);

$curl = "curl {$baseUrl}/chat/completions \\\n"
    . "  -H \"Authorization: Bearer YOUR_API_KEY\" \\\n"
    . "  -H \"Content-Type: application/json\" \\\n"
    . "  -d '{\"model\":\"{$firstCategory}\",\"messages\":[{\"role\":\"user\",\"content\":\"سلام!\"}]}'";

$directCurl = "curl {$baseUrl}/chat/completions \\\n"
    . "  -H \"Authorization: Bearer YOUR_API_KEY\" \\\n"
    . "  -H \"Content-Type: application/json\" \\\n"
    . "  -d '{\"model\":\"{$firstDirect}\",\"max_tokens\":1024,\"messages\":[{\"role\":\"user\",\"content\":\"یک تابع پایتون برای مرتب‌سازی بنویس\"}]}'";

$python = "from openai import OpenAI\n\n"
    . "client = OpenAI(\n"
    . "    base_url=\"{$baseUrl}\",\n"
    . "    api_key=\"YOUR_API_KEY\",\n"
    . ")\n\n"
    . "stream = client.chat.completions.create(\n"
    . "    model=\"{$firstCategory}\",\n"
    . "    messages=[{\"role\": \"user\", \"content\": \"یک متن کوتاه فارسی بنویس\"}],\n"
    . "    stream=True,\n"
    . ")\n\n"
    . "for chunk in stream:\n"
    . "    print(chunk.choices[0].delta.content or \"\", end=\"\")";
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black">API من</h1>
            <p class="mt-1 text-xs text-black">
                یک کلید بگیر، آدرس را در برنامه‌ات بگذار و پیام بفرست. همین.
            </p>
        </div>
        <div class="flex gap-2">
            <a href="#tokens" class="pb-btn-ghost !py-2 text-xs">کلیدهای من</a>
            <a href="#samples" class="pb-btn-primary !py-2 text-xs">شروع سریع</a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="pb-stat sm:col-span-2">
            <span class="pb-stat-label">آدرس پایه (Base URL)</span>
            <div class="mt-1 flex items-center gap-2">
                <code dir="ltr" class="min-w-0 flex-1 overflow-x-auto text-left text-sm text-black"><?= e($baseUrl) ?></code>
                <button type="button" class="pb-icon-btn" data-copy-value="<?= e($baseUrl) ?>" title="کپی آدرس" aria-label="کپی آدرس">
                    <?= View::capture('components/icon', ['name' => 'copy', 'size' => 15]) ?>
                </button>
            </div>
            <span class="mt-1 text-[11px] text-black">سازگار با OpenAI SDK · خروجی JSON · استریم اختیاری</span>
        </div>
        <div class="pb-stat">
            <span class="pb-stat-label">سهمیه API امروز</span>
            <span class="pb-stat-value"><?= $apiLimit === null ? 'نامحدود' : fa_digits((string) max(0, $apiLimit - $apiUsed)) ?></span>
            <span class="text-[11px] text-black">
                <?= $apiLimit === null ? 'بدون محدودیت' : 'از ' . fa_digits((string) $apiLimit) . ' درخواست' ?>
            </span>
        </div>
    </div>

    <section class="grid gap-3 sm:grid-cols-3">
        <?php foreach ([
            ['۱', 'کلید بساز', 'یک کلید با نام دلخواه بساز؛ بعداً هم می‌توانی ببینی‌اش.'],
            ['۲', 'آدرس را بگذار', 'Base URL را در OpenAI SDK یا ابزارت وارد کن.'],
            ['۳', 'مدل را انتخاب کن', 'یک مدل آماده یا کد مدل واقعی بفرست و پاسخ بگیر.'],
        ] as $step): ?>
            <div class="pb-card flex gap-3 p-4">
                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700"><?= $step[0] ?></span>
                <div>
                    <p class="text-xs font-semibold text-black"><?= e($step[1]) ?></p>
                    <p class="mt-1 text-[11px] leading-5 text-black"><?= e($step[2]) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <section id="tokens" class="pb-card scroll-mt-24">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-black">کلیدهای API من</h2>
                <p class="mt-0.5 text-[11px] text-black">هر کلید را با آیکن چشم نمایش بده یا کپی کن.</p>
            </div>
            <span class="text-[11px] text-black">حداکثر ۵ کلید فعال</span>
        </div>

        <div class="pb-scroll-x">
            <table class="pb-table">
                <thead>
                <tr>
                    <th>نام</th>
                    <th>کلید</th>
                    <th>آخرین استفاده</th>
                    <th>وضعیت</th>
                    <th class="text-left">عملیات</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($tokens === []): ?>
                    <tr><td colspan="5" class="py-8 text-center text-xs text-black">هنوز کلیدی نساخته‌ای. از فرم پایین شروع کن.</td></tr>
                <?php endif; ?>
                <?php foreach ($tokens as $token): ?>
                    <?php
                    $plain = is_string($token['plain_token'] ?? null) ? (string) $token['plain_token'] : null;
                    $masked = (string) $token['token_prefix'] . '…';
                    ?>
                    <tr data-token-row>
                        <td class="text-xs font-medium text-black"><?= e($token['name']) ?></td>
                        <td>
                            <?php if ($plain !== null): ?>
                                <div class="flex items-center gap-1.5">
                                    <code dir="ltr" class="inline-block max-w-56 overflow-x-auto align-middle text-left text-[11px] text-black"
                                          data-token-value data-token-full="<?= e($plain) ?>" data-token-masked="<?= e($masked) ?>" data-revealed="0"><?= e($masked) ?></code>
                                    <button type="button" class="pb-icon-btn" data-token-toggle aria-pressed="false" title="نمایش کلید" aria-label="نمایش کلید">
                                        <?= View::capture('components/icon', ['name' => 'eye', 'size' => 14]) ?>
                                    </button>
                                    <button type="button" class="pb-icon-btn" data-copy-value="<?= e($plain) ?>" title="کپی کلید" aria-label="کپی کلید">
                                        <?= View::capture('components/icon', ['name' => 'copy', 'size' => 14]) ?>
                                    </button>
                                </div>
                            <?php else: ?>
                                <code dir="ltr" class="text-[11px] text-black"><?= e($masked) ?></code>
                                <p class="mt-1 text-[10px] text-black">کلید قدیمی است؛ برای نمایش کامل یک کلید جدید بساز.</p>
                            <?php endif; ?>
                        </td>
                        <td class="whitespace-nowrap text-[11px] text-black"><?= $token['last_used_at'] ? e(jdatetime((string) $token['last_used_at'])) : '—' ?></td>
                        <td>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] <?= (int) $token['is_active'] === 1 ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-gray-200 bg-gray-50 text-black' ?>">
                                <?= (int) $token['is_active'] === 1 ? 'فعال' : 'غیرفعال' ?>
                            </span>
                        </td>
                        <td class="text-left">
                            <?php if ((int) $token['is_active'] === 1): ?>
                                <form method="post" action="<?= e(url('/panel/api/tokens/' . $token['id'] . '/revoke')) ?>"
                                      onsubmit="return confirm('این کلید غیرفعال شود؟ درخواست‌های آن متوقف می‌شوند.');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="pb-icon-btn-danger" title="غیرفعال‌سازی" aria-label="غیرفعال‌سازی">
                                        <?= View::capture('components/icon', ['name' => 'trash', 'size' => 15]) ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form method="post" action="<?= e(url('/panel/api/tokens')) ?>" class="flex flex-wrap items-end gap-2 border-t border-gray-100 px-5 py-4">
            <?= csrf_field() ?>
            <div class="min-w-44 flex-1">
                <label class="pb-label" for="token-name">نام کلید جدید</label>
                <input id="token-name" name="name" class="pb-input" placeholder="مثلاً اپلیکیشن موبایل" maxlength="60">
            </div>
            <button type="submit" class="pb-btn-primary">
                <?= View::capture('components/icon', ['name' => 'plus', 'size' => 16]) ?>
                ساخت کلید
            </button>
        </form>
    </section>

    <section id="models" class="grid gap-5 scroll-mt-24 lg:grid-cols-2">
        <div class="pb-card p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-black">مدل‌های آماده پارسی‌بیت</h2>
                    <p class="mt-1 text-[11px] leading-6 text-black">
                        این‌ها «مدل مجازی» هستند؛ خودشان بین مدل‌های سالم پشت سر هم تلاش می‌کنند. در فیلد model همین شناسه‌ها را بفرست.
                    </p>
                </div>
                <span class="pb-chip-brand text-[10px]">پیشنهادی</span>
            </div>
            <div class="mt-4 grid gap-2 sm:grid-cols-2">
                <?php foreach ($categories as $category): ?>
                    <div class="rounded-xl border border-gray-100 p-3">
                        <code dir="ltr" class="text-[11px] text-brand-700"><?= e($category['slug']) ?></code>
                        <p class="mt-1 text-xs text-black"><?= e($category['name_fa']) ?></p>
                        <p class="mt-0.5 text-[10px] text-black"><?= fa_digits((string) count($category['models'])) ?> مدل</p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="pb-card p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-black">مدل‌های مستقیم</h2>
                    <p class="mt-1 text-[11px] leading-6 text-black">
                        اگر لازم داری دقیقاً یک مدل مشخص را صدا بزنی، کد واقعی مدل را در فیلد model بگذار.
                    </p>
                </div>
                <span class="rounded-full px-2 py-0.5 text-[10px] <?= $allowDirect ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?>">
                    <?= $allowDirect ? 'فعال' : 'خاموش' ?>
                </span>
            </div>

            <?php if ($allowDirect): ?>
                <div class="mt-3 flex max-h-40 flex-wrap gap-1.5 overflow-y-auto">
                    <?php foreach ($directModels as $model): ?>
                        <code dir="ltr" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-1 text-[10px] text-black"
                              title="<?= e($model['provider_name']) ?>"><?= e($model['model_code']) ?></code>
                    <?php endforeach; ?>
                </div>
                <p class="mt-3 text-[10px] leading-5 text-black">
                    نمونه: <code dir="ltr" class="text-brand-700">model="<?= e($firstDirect) ?>"</code> — این مدل: <?= e($firstDirectName) ?>
                </p>
            <?php else: ?>
                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-[11px] leading-6 text-amber-800">
                    الان فقط مدل‌های مجازی در دسترس کاربران هستند. برای فعال‌کردن مدل‌های مستقیم، مدیر باید در تنظیمات
                    «اجازه فراخوانی مستقیم نام مدل واقعی» را روشن کند.
                    <?php if (is_admin()): ?>
                        <a href="<?= e(url('/panel/settings')) ?>" class="mt-1 block font-medium text-amber-900 underline">رفتن به تنظیمات</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section id="samples" class="grid gap-5 scroll-mt-24 lg:grid-cols-2">
        <div class="pb-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-black">نمونه cURL</h2>
                    <p class="mt-0.5 text-[10px] text-black">یک درخواست ساده با مدل مجازی</p>
                </div>
                <button type="button" class="pb-icon-btn" data-copy-target="curl-sample" title="کپی نمونه" aria-label="کپی نمونه">
                    <?= View::capture('components/icon', ['name' => 'copy', 'size' => 15]) ?>
                </button>
            </div>
            <pre dir="ltr" class="overflow-x-auto px-4 py-4 text-left text-[11px] leading-6 text-black"><code id="curl-sample"><?= e($curl) ?></code></pre>
        </div>

        <div class="pb-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-black">نمونه Python با استریم</h2>
                    <p class="mt-0.5 text-[10px] text-black">پاسخ کلمه‌به‌کلمه؛ مناسب چت</p>
                </div>
                <button type="button" class="pb-icon-btn" data-copy-target="python-sample" title="کپی نمونه" aria-label="کپی نمونه">
                    <?= View::capture('components/icon', ['name' => 'copy', 'size' => 15]) ?>
                </button>
            </div>
            <pre dir="ltr" class="max-h-72 overflow-auto px-4 py-4 text-left text-[11px] leading-6 text-black"><code id="python-sample"><?= e($python) ?></code></pre>
        </div>
    </section>

    <?php if ($allowDirect): ?>
        <section class="pb-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-black">نمونه فراخوانی مستقیم</h2>
                    <p class="mt-0.5 text-[10px] text-black">همان API، فقط با کد واقعی مدل</p>
                </div>
                <button type="button" class="pb-icon-btn" data-copy-target="direct-sample" title="کپی نمونه" aria-label="کپی نمونه">
                    <?= View::capture('components/icon', ['name' => 'copy', 'size' => 15]) ?>
                </button>
            </div>
            <pre dir="ltr" class="overflow-x-auto px-4 py-4 text-left text-[11px] leading-6 text-black"><code id="direct-sample"><?= e($directCurl) ?></code></pre>
        </section>
    <?php endif; ?>

    <details class="pb-card p-4">
        <summary class="cursor-pointer text-xs font-medium text-black">نکته‌های ساده و محدودیت‌ها</summary>
        <div class="mt-3 space-y-1.5 text-[11px] leading-6 text-black">
            <p>هر پیام ورودی حداکثر <?= fa_digits((string) $maxInput) ?> کاراکتر و خروجی هر پاسخ حداکثر <?= fa_digits((string) $maxTokens) ?> توکن است.</p>
            <p>سهمیه فقط وقتی کم می‌شود که پاسخ موفق برگردد؛ خطای سرویس‌دهنده سهمیه را مصرف نمی‌کند.</p>
            <p>اگر یک مدل خطا بدهد، سیستم در صورت اجازه روی مدل بعدی همان دسته تلاش می‌کند.</p>
            <p>پاسخ‌ها ممکن است ناقص یا دارای خطا باشند؛ برای کارهای مهم خروجی را بررسی کن.</p>
        </div>
    </details>

    <details class="pb-card p-4">
        <summary class="cursor-pointer text-xs font-medium text-black">آخرین درخواست‌های API</summary>
        <div class="mt-3 overflow-x-auto">
            <table class="pb-table">
                <thead>
                <tr>
                    <th>زمان</th>
                    <th>مدل</th>
                    <th>وضعیت</th>
                    <th>توکن</th>
                    <th>مدت</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($recentLogs === []): ?>
                    <tr><td colspan="5" class="py-6 text-center text-xs text-black">درخواستی ثبت نشده است.</td></tr>
                <?php endif; ?>
                <?php foreach ($recentLogs as $log): ?>
                    <tr>
                        <td class="whitespace-nowrap text-xs text-black"><?= e(jdatetime((string) $log['created_at'])) ?></td>
                        <td><code dir="ltr" class="text-[11px] text-black"><?= e((string) $log['model_code']) ?></code></td>
                        <td>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] <?= $log['status'] === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' ?>">
                                <?= $log['status'] === 'success' ? 'موفق' : 'خطا' ?>
                            </span>
                        </td>
                        <td class="text-xs text-black"><?= fa_digits((string) ((int) $log['prompt_tokens'] + (int) $log['completion_tokens'])) ?></td>
                        <td class="text-xs text-black"><?= fa_digits((string) $log['duration_ms']) ?> ms</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
</div>
