<?php
/**
 * تنظیمات سامانه
 * @var array<string, array<string, mixed>> $schema
 * @var array<string, string> $values
 */
use App\Support\View;
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black">تنظیمات سامانه</h1>
            <p class="mt-1 text-xs text-black">
                تغییر تنظیمات بلافاصله روی درخواست‌های جدید اعمال می‌شود. دکمه‌ها و کلیدها اینجا نمایش داده نمی‌شوند.
            </p>
        </div>
        <span class="pb-chip-brand text-[11px]">گزینه‌های مهم آیکن راهنما دارند</span>
    </div>

    <form method="post" action="<?= e(url('/panel/settings')) ?>" class="space-y-5">
        <?= csrf_field() ?>

        <?php foreach ($schema as $groupKey => $group): ?>
            <section class="pb-card p-5">
                <h2 class="text-sm font-semibold text-black"><?= e($group['title'] ?? $groupKey) ?></h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <?php foreach ((array) ($group['items'] ?? []) as $key => $definition):
                        $type = (string) ($definition['type'] ?? 'text');
                        $current = (string) ($values[$key] ?? '');
                        $inputId = 'setting-' . $key;
                        $info = (string) ($definition['info'] ?? '');
                        $label = (string) ($definition['label'] ?? $key);
                        ?>
                        <div class="<?= $type === 'toggle' ? 'sm:col-span-1' : '' ?>">
                            <?php if ($type === 'toggle'): ?>
                                <div class="flex h-full items-start justify-between gap-2 rounded-xl border border-gray-100 p-3">
                                    <label class="flex cursor-pointer items-start gap-2.5">
                                        <input id="<?= e($inputId) ?>" type="checkbox" name="<?= e($key) ?>" value="1"
                                               <?= $current === '1' ? 'checked' : '' ?>
                                               class="mt-0.5 size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                                        <span>
                                            <span class="block text-sm text-black"><?= e($label) ?></span>
                                            <?php if (!empty($definition['help'])): ?>
                                                <span class="mt-0.5 block text-[11px] leading-5 text-black"><?= e($definition['help']) ?></span>
                                            <?php endif; ?>
                                            <?php if ($key === 'allow_direct_model_access'): ?>
                                                <span class="mt-1 block text-[10px] <?= $current === '1' ? 'text-emerald-700' : 'text-amber-700' ?>">
                                                    وضعیت فعلی: <?= $current === '1' ? 'فعال؛ صفحه API من بخش مدل‌های مستقیم را نشان می‌دهد.' : 'غیرفعال؛ فقط مدل‌های مجازی (دسته‌ها) در دسترس کاربران است.' ?>
                                                </span>
                                            <?php endif; ?>
                                        </span>
                                    </label>
                                    <?php if ($info !== ''): ?>
                                        <button type="button" class="pb-info-btn" aria-label="توضیح <?= e($label) ?>"
                                                data-modal-open="setting-help" data-modal-title="<?= e($label) ?>" data-modal-body="<?= e($info) ?>">
                                            <?= View::capture('components/icon', ['name' => 'info', 'size' => 12]) ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="flex items-center gap-1.5">
                                    <label class="pb-label !mb-0" for="<?= e($inputId) ?>"><?= e($label) ?></label>
                                    <?php if ($info !== ''): ?>
                                        <button type="button" class="pb-info-btn" aria-label="توضیح <?= e($label) ?>"
                                                data-modal-open="setting-help" data-modal-title="<?= e($label) ?>" data-modal-body="<?= e($info) ?>">
                                            <?= View::capture('components/icon', ['name' => 'info', 'size' => 12]) ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <?php if ($type === 'select'): ?>
                                    <select id="<?= e($inputId) ?>" name="<?= e($key) ?>" class="pb-select mt-1.5">
                                        <?php foreach ((array) ($definition['options'] ?? []) as $optionValue => $optionLabel): ?>
                                            <option value="<?= e((string) $optionValue) ?>" <?= $current === (string) $optionValue ? 'selected' : '' ?>>
                                                <?= e((string) $optionLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($type === 'number'): ?>
                                    <input id="<?= e($inputId) ?>" name="<?= e($key) ?>" type="number"
                                           min="<?= e((string) ($definition['min'] ?? 0)) ?>"
                                           max="<?= e((string) ($definition['max'] ?? 1000000)) ?>"
                                           class="pb-input mt-1.5" value="<?= e($current) ?>">
                                <?php else: ?>
                                    <input id="<?= e($inputId) ?>" name="<?= e($key) ?>" class="pb-input mt-1.5" value="<?= e($current) ?>"
                                           dir="<?= $key === 'cooldown_steps_5xx' ? 'ltr' : 'auto' ?>">
                                <?php endif; ?>
                                <?php if (!empty($definition['help'])): ?>
                                    <p class="mt-1 text-[11px] leading-5 text-black"><?= e($definition['help']) ?></p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

        <div class="flex justify-end gap-2">
            <button type="submit" class="pb-btn-primary text-xs">ذخیره تنظیمات</button>
        </div>
    </form>

    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs leading-6 text-amber-800">
        نکته: پس از تغییر تایم‌اوت‌ها یا پله‌های Cooldown، درخواست‌های در حال اجرا با مقادیر قبلی ادامه پیدا می‌کنند.
    </div>

    <?= View::capture('components/modal', ['id' => 'setting-help', 'title' => 'توضیح تنظیم']) ?>
</div>
