<?php
/**
 * صفحه چت کاربران (استریم SSE از دروازه داخلی)
 * @var array<int, array<string, mixed>> $categories
 * @var int|null $chatRemaining
 * @var int|null $chatLimit
 */
$first = $categories[0]['slug'] ?? 'parsibit-auto';
?>
<div class="grid gap-5 xl:grid-cols-[1fr_280px]">
    <section class="pb-card flex min-h-[70vh] flex-col overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3">
            <div class="flex items-center gap-2">
                <span class="grid size-9 place-items-center rounded-xl bg-brand-50 text-brand-600">
                    <?= \App\Support\View::capture('components/icon', ['name' => 'chat', 'size' => 18]) ?>
                </span>
                <div>
                    <p class="text-sm font-semibold text-gray-900">چت هوش مصنوعی</p>
                    <p class="text-[11px] text-gray-400">پاسخ‌ها به صورت لحظه‌ای (استریم) دریافت می‌شوند.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <label class="sr-only" for="chat-model">مدل</label>
                <select id="chat-model" class="pb-select !w-auto !py-2 text-xs">
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category['slug']) ?>"><?= e($category['name_fa']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="chat-reset" class="pb-btn-ghost !px-3 !py-2 text-xs">گفتگوی جدید</button>
            </div>
        </div>

        <div id="chat-messages" class="flex-1 space-y-4 overflow-y-auto px-4 py-5" data-chat-messages>
            <div class="mx-auto max-w-md rounded-2xl border border-dashed border-gray-200 bg-gray-50/70 p-6 text-center" data-chat-empty>
                <p class="text-sm font-medium text-gray-800">سلام 👋</p>
                <p class="mt-2 text-xs leading-6 text-gray-500">
                    سؤالی بنویسید تا از بهترین مدل سالم موجود پاسخ بگیرید.
                    می‌توانید مدل را از منوی بالا انتخاب کنید.
                </p>
            </div>
        </div>

        <form id="chat-form" class="border-t border-gray-100 bg-white p-3 sm:p-4"
              data-chat-endpoint="<?= e(url('/panel/chat/send')) ?>">
            <div class="flex items-end gap-2">
                <textarea id="chat-input" name="message" rows="1" placeholder="پیام خود را بنویسید… (Enter برای ارسال)"
                          class="pb-textarea max-h-40 min-h-[46px] flex-1 resize-y"></textarea>
                <button type="submit" id="chat-send" class="pb-btn-primary h-[46px] px-4">
                    <span data-send-label>ارسال</span>
                </button>
            </div>
            <div class="mt-2 flex items-center justify-between text-[11px] text-gray-400">
                <span>Enter = ارسال · Shift+Enter = خط جدید</span>
                <span id="chat-status" data-chat-status></span>
            </div>
        </form>
    </section>

    <aside class="space-y-4">
        <div class="pb-card p-4">
            <h2 class="text-xs font-semibold text-gray-900">سهمیه امروز</h2>
            <p class="mt-2 text-2xl font-semibold text-gray-900">
                <?= $chatRemaining === null ? 'نامحدود' : fa_digits((string) $chatRemaining) ?>
            </p>
            <p class="text-[11px] text-gray-400">
                <?= $chatLimit === null ? 'مدیر سیستم محدودیت ندارد.' : 'از ' . fa_digits((string) $chatLimit) . ' پیام مجاز امروز' ?>
            </p>
        </div>

        <div class="pb-card p-4">
            <h2 class="text-xs font-semibold text-gray-900">دسته‌های موجود</h2>
            <ul class="mt-3 space-y-2">
                <?php foreach ($categories as $category): ?>
                    <li class="rounded-xl border border-gray-100 px-3 py-2">
                        <p class="text-xs font-medium text-gray-800"><?= e($category['name_fa']) ?></p>
                        <p dir="ltr" class="text-left text-[10px] text-gray-400"><?= e($category['slug']) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="rounded-2xl border border-brand-100 bg-brand-50 p-4 text-xs leading-6 text-brand-800">
            پاسخ‌ها ممکن است ناقص یا دارای خطا باشند. برای کارهای حساس، خروجی را بررسی کنید.
        </div>
    </aside>
</div>
<script>
    window.PB_CHAT = {
        defaultModel: <?= json_encode($first, JSON_UNESCAPED_UNICODE) ?>,
        storageKey: 'pb_chat_v1'
    };
</script>
