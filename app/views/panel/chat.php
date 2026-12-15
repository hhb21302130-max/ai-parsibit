<?php
/**
 * صفحه چت کاربران (استریم SSE از دروازه داخلی)
 * @var array<int, array<string, mixed>> $categories
 * @var array<int, array<string, mixed>> $directModels
 * @var array<string, array<string, string>> $modelQuotas
 */
use App\Support\View;

$first = $categories[0]['slug'] ?? 'parsibit-auto';
?>
<section class="mx-auto flex min-h-[calc(100vh-9rem)] w-full max-w-3xl flex-col">
    <div class="flex items-center justify-between pb-3">
        <p class="text-xs text-black">گفتگو با هوش مصنوعی پارسی بیت</p>
        <button type="button" id="chat-reset" class="pb-btn-ghost !px-3 !py-2 text-xs">
            <?= View::capture('components/icon', ['name' => 'refresh', 'size' => 15]) ?>
            گفتگوی جدید
        </button>
    </div>

    <div id="chat-messages" class="flex-1 space-y-5 overflow-y-auto py-4" data-chat-messages>
        <div class="mx-auto mt-10 max-w-md text-center" data-chat-empty>
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-600">
                <?= View::capture('components/icon', ['name' => 'chat', 'size' => 26]) ?>
            </span>
            <p class="mt-4 text-lg font-semibold text-black">چطور می‌توانم کمکت کنم؟</p>
            <p class="mt-2 text-xs leading-6 text-black">
                پیامت را بنویس؛ پاسخ از بهترین مدل سالم موجود گرفته می‌شود.
            </p>
        </div>
    </div>

    <form id="chat-form" class="sticky bottom-0 mt-2 rounded-2xl border border-gray-200 bg-white p-3 shadow-sm"
          data-chat-endpoint="<?= e(url('/panel/chat/send')) ?>">
        <div class="flex items-end gap-2">
            <div class="min-w-0 flex-1">
                <textarea id="chat-input" name="message" rows="1" placeholder="پیام خود را بنویسید…"
                          class="pb-textarea max-h-44 min-h-[48px] w-full resize-y border-0 bg-transparent px-1 focus:ring-0"></textarea>
                <div class="mt-1 flex items-center justify-between gap-2 border-t border-gray-100 pt-2">
                    <div class="flex min-w-0 items-center gap-2">
                        <label class="sr-only" for="chat-model">مدل</label>
                        <select id="chat-model" class="pb-select !w-auto !py-1.5 text-[11px]">
                            <optgroup label="مدل‌های آماده پارسی‌بیت">
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= e($category['slug']) ?>"><?= e($category['name_fa']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php if ($directModels !== []): ?>
                                <optgroup label="مدل‌های مستقیم">
                                    <?php foreach ($directModels as $model): ?>
                                        <?php $modelName = (string) ($model['display_name_fa'] ?: $model['display_name'] ?: $model['model_code']); ?>
                                        <option value="<?= e($model['model_code']) ?>"><?= e($modelName) ?> — <?= e($model['quota']['messages_label']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                        <span id="chat-status" data-chat-status class="truncate text-[10px] text-black"></span>
                    </div>
                    <span class="hidden text-[10px] text-black sm:inline">Enter = ارسال</span>
                </div>
                <p data-chat-model-quota class="mt-1 truncate text-[10px] leading-5 text-black">
                    مدل آماده پارسی‌بیت؛ انتخاب خودکار بین چند مدل.
                </p>
            </div>
            <button type="submit" id="chat-send"
                    class="grid size-12 shrink-0 place-items-center rounded-xl bg-brand-500 text-white transition hover:bg-brand-600 disabled:opacity-50"
                    aria-label="ارسال پیام">
                <span data-send-label><?= View::capture('components/icon', ['name' => 'arrow-left', 'size' => 20]) ?></span>
            </button>
        </div>
    </form>
</section>
<script>
    window.PB_CHAT = {
        defaultModel: <?= json_encode($first, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        modelQuotas: <?= json_encode($modelQuotas, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        storageKey: 'pb_chat_v1'
    };
</script>
