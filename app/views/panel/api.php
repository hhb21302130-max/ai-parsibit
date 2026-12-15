<?php
/**
 * API من: توکن‌ها، مستندات و مصرف
 * @var array<int, array<string, mixed>> $tokens
 * @var string|null $newToken
 * @var array<int, array<string, mixed>> $categories
 * @var string $baseUrl
 * @var int|null $apiLimit
 * @var int $apiUsed
 * @var array<int, array<string, mixed>> $recentLogs
 * @var int|string $maxTokens
 */
use App\Support\View;

$curl = "curl {$baseUrl}/chat/completions \\\n"
    . "  -H \"Authorization: Bearer YOUR_API_KEY\" \\\n"
    . "  -H \"Content-Type: application/json\" \\\n"
    . "  -d '{\"model\":\"parsibit-auto\",\"messages\":[{\"role\":\"user\",\"content\":\"سلام\"}]}'";

$python = "from openai import OpenAI\n\n"
    . "client = OpenAI(\n"
    . "    base_url=\"{$baseUrl}\",\n"
    . "    api_key=\"YOUR_API_KEY\",\n"
    . ")\n\n"
    . "stream = client.chat.completions.create(\n"
    . "    model=\"parsibit-persian\",\n"
    . "    messages=[{\"role\": \"user\", \"content\": \"یک متن کوتاه فارسی بنویس\"}],\n"
    . "    stream=True,\n"
    . ")\n\n"
    . "for chunk in stream:\n"
    . "    print(chunk.choices[0].delta.content or \"\", end=\"\")";
?>
<div class="space-y-5">
    <?php if ($newToken !== null): ?>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 sm:p-5">
            <p class="text-sm font-semibold text-emerald-900">کلید API جدید شما ساخته شد</p>
            <p class="mt-1 text-xs text-emerald-800">این متن فقط یک بار نمایش داده می‌شود؛ آن را در جای امنی ذخیره کنید.</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <code id="new-token" dir="ltr" class="min-w-0 flex-1 overflow-x-auto rounded-xl border border-emerald-200 bg-white px-3 py-2 text-left text-xs text-black"><?= e($newToken) ?></code>
                <button type="button" class="pb-btn-ghost !py-2 text-xs" data-copy-target="new-token">کپی</button>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="pb-stat sm:col-span-2">
            <span class="pb-stat-label">آدرس پایه (Base URL)</span>
            <div class="mt-1 flex items-center gap-2">
                <code dir="ltr" class="min-w-0 flex-1 overflow-x-auto text-left text-sm text-black"><?= e($baseUrl) ?></code>
                <button type="button" class="pb-btn-ghost !px-2.5 !py-1.5 text-xs" data-copy-target="base-url">کپی</button>
            </div>
            <span id="base-url" class="hidden"><?= e($baseUrl) ?></span>
            <span class="mt-1 text-[11px] text-black">سازگار با OpenAI SDK · استریم SSE · خطاهای استاندارد</span>
        </div>
        <div class="pb-stat">
            <span class="pb-stat-label">سهمیه API امروز</span>
            <span class="pb-stat-value">
                <?= $apiLimit === null ? 'نامحدود' : fa_digits((string) max(0, $apiLimit - $apiUsed)) ?>
            </span>
            <span class="text-[11px] text-black">
                <?= $apiLimit === null ? 'بدون محدودیت' : 'از ' . fa_digits((string) $apiLimit) . ' درخواست' ?>
            </span>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.15fr_0.85fr]">
        <section class="pb-card">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-black">کلیدهای API من</h2>
                <span class="text-[11px] text-black">حداکثر ۵ کلید فعال</span>
            </div>

            <div class="pb-scroll-x">
                <table class="pb-table">
                    <thead>
                    <tr>
                        <th>نام</th>
                        <th>پیشوند</th>
                        <th>آخرین استفاده</th>
                        <th>وضعیت</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($tokens === []): ?>
                        <tr><td colspan="5" class="py-6 text-center text-xs text-black">هنوز کلیدی نساخته‌اید.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($tokens as $token): ?>
                        <tr>
                            <td class="font-medium text-black"><?= e($token['name']) ?></td>
                            <td><code dir="ltr" class="text-xs text-black"><?= e($token['token_prefix']) ?>…</code></td>
                            <td class="text-xs text-black"><?= $token['last_used_at'] ? e(jdatetime((string) $token['last_used_at'])) : '—' ?></td>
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
                <div class="min-w-40 flex-1">
                    <label class="pb-label" for="token-name">نام کلید جدید</label>
                    <input id="token-name" name="name" class="pb-input" placeholder="مثلاً اپلیکیشن موبایل" maxlength="60">
                </div>
                <button type="submit" class="pb-btn-primary">ساخت کلید</button>
            </form>
        </section>

        <section class="space-y-4">
            <div class="pb-card p-5">
                <h2 class="text-sm font-semibold text-black">مدل‌های مجازی</h2>
                <p class="mt-1 text-xs text-black">در فیلد model از این شناسه‌ها استفاده کنید.</p>
                <ul class="mt-4 space-y-2">
                    <?php foreach ($categories as $category): ?>
                        <li class="rounded-xl border border-gray-100 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <code dir="ltr" class="text-[11px] text-brand-700"><?= e($category['slug']) ?></code>
                                <span class="text-[10px] text-black"><?= fa_digits((string) count($category['models'])) ?> مدل</span>
                            </div>
                            <p class="mt-1 text-xs text-black"><?= e($category['name_fa']) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="pb-card p-5 text-xs leading-6 text-black">
                <h2 class="mb-2 text-sm font-semibold text-black">نکات مهم</h2>
                <ul class="list-disc space-y-1.5 pr-4">
                    <li>سقف ورودی هر پیام: <?= fa_digits('8000') ?> کاراکتر و سقف خروجی: <?= fa_digits((string) $maxTokens) ?> توکن.</li>
                    <li>سهمیه فقط در صورت پاسخ موفق کسر می‌شود.</li>
                    <li>خطاهای ۴۲۹ یا ۵۰۰ سرویس‌دهنده، سهمیه شما را مصرف نمی‌کند.</li>
                    <li>در صورت خطای ۵۰۳، نتیجه خودکار روی مدل دیگری آزمایش می‌شود.</li>
                </ul>
            </div>
        </section>
    </div>

    <section class="grid gap-5 lg:grid-cols-2">
        <div class="pb-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-black">نمونه cURL</h2>
                <button type="button" class="text-xs text-brand-600" data-copy-target="curl-sample">کپی</button>
            </div>
            <pre dir="ltr" class="overflow-x-auto px-4 py-4 text-left text-[11px] leading-6 text-black"><code id="curl-sample"><?= e($curl) ?></code></pre>
        </div>

        <div class="pb-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-black">نمونه Python (استریم)</h2>
                <button type="button" class="text-xs text-brand-600" data-copy-target="python-sample">کپی</button>
            </div>
            <pre dir="ltr" class="max-h-80 overflow-auto px-4 py-4 text-left text-[11px] leading-6 text-black"><code id="python-sample"><?= e($python) ?></code></pre>
        </div>
    </section>

    <section class="pb-card">
        <div class="border-b border-gray-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-black">آخرین درخواست‌های API</h2>
        </div>
        <div class="pb-scroll-x">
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
    </section>
</div>
