<?php
/**
 * جزئیات یک لاگ
 * @var array<string, mixed> $log
 */
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-gray-900">لاگ #<?= fa_digits((string) $log['id']) ?></h1>
            <p class="mt-1 text-xs text-gray-500"><?= e(jdatetime((string) $log['created_at'])) ?> · به وقت تهران</p>
        </div>
        <a href="<?= e(url('/panel/logs')) ?>" class="pb-btn-ghost text-xs">بازگشت به لاگ‌ها</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="pb-stat"><span class="pb-stat-label">کاربر</span><span class="pb-stat-value text-sm"><?= e(trim((string) ($log['first_name'] ?? '') . ' ' . (string) ($log['last_name'] ?? ''))) ?: '—' ?></span><span class="text-[11px] text-gray-400" dir="ltr"><?= e((string) ($log['mobile'] ?? '')) ?></span></div>
        <div class="pb-stat"><span class="pb-stat-label">سرویس‌دهنده</span><span class="pb-stat-value text-sm"><?= e((string) ($log['provider_name'] ?? '—')) ?></span><span class="text-[11px] text-gray-400" dir="ltr"><?= e((string) $log['model_code']) ?></span></div>
        <div class="pb-stat"><span class="pb-stat-label">توکن مصرفی</span><span class="pb-stat-value text-sm"><?= fa_digits((string) ((int) $log['prompt_tokens'] + (int) $log['completion_tokens'])) ?></span><span class="text-[11px] text-gray-400">ورودی <?= fa_digits((string) $log['prompt_tokens']) ?> · خروجی <?= fa_digits((string) $log['completion_tokens']) ?></span></div>
        <div class="pb-stat"><span class="pb-stat-label">وضعیت</span>
            <span class="pb-stat-value text-sm <?= $log['status'] === 'success' ? 'text-emerald-600' : 'text-rose-600' ?>">
                <?= $log['status'] === 'success' ? 'موفق' : 'خطا' ?>
            </span>
            <span class="text-[11px] text-gray-400">
                <?= $log['source'] === 'chat' ? 'صفحه چت' : 'API' ?> · تلاش <?= fa_digits((string) $log['attempts']) ?> · <?= fa_digits((string) $log['duration_ms']) ?> ms
            </span>
        </div>
    </div>

    <?php if ((string) ($log['error_message'] ?? '') !== ''): ?>
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs leading-6 text-rose-800">
            <p class="font-semibold">خطا (کد <?= e((string) $log['error_code']) ?>)</p>
            <p class="mt-1 whitespace-pre-wrap"><?= e((string) $log['error_message']) ?></p>
        </div>
    <?php endif; ?>

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="pb-card overflow-hidden">
            <div class="border-b border-gray-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-gray-900">پرامپت ارسال‌شده</h2>
            </div>
            <pre class="max-h-96 overflow-auto whitespace-pre-wrap px-5 py-4 text-xs leading-7 text-gray-700"><?= e((string) $log['prompt']) ?></pre>
        </section>
        <section class="pb-card overflow-hidden">
            <div class="border-b border-gray-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-gray-900">پاسخ دریافتی</h2>
            </div>
            <pre class="max-h-96 overflow-auto whitespace-pre-wrap px-5 py-4 text-xs leading-7 text-gray-700"><?= e((string) $log['response']) ?></pre>
        </section>
    </div>

    <div class="text-[11px] text-gray-400">
        IP: <span dir="ltr"><?= e((string) $log['ip']) ?></span>
        · مدل مجازی: <span dir="ltr"><?= e((string) $log['virtual_model']) ?></span>
    </div>
</div>
