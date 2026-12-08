<?php
/**
 * تنظیمات سامانه
 * @var array<string, array<string, mixed>> $schema
 * @var array<string, string> $values
 */
?>
<div class="space-y-5">
    <div>
        <h1 class="text-lg font-semibold text-gray-900">تنظیمات سامانه</h1>
        <p class="mt-1 text-xs text-gray-500">
            تغییر تنظیمات بلافاصله روی درخواست‌های جدید اعمال می‌شود. دکمه‌ها و کلیدها اینجا نمایش داده نمی‌شوند.
        </p>
    </div>

    <form method="post" action="<?= e(url('/panel/settings')) ?>" class="space-y-5">
        <?= csrf_field() ?>

        <?php foreach ($schema as $groupKey => $group): ?>
            <section class="pb-card p-5">
                <h2 class="text-sm font-semibold text-gray-900"><?= e($group['title'] ?? $groupKey) ?></h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <?php foreach ((array) ($group['items'] ?? []) as $key => $definition):
                        $type = (string) ($definition['type'] ?? 'text');
                        $current = (string) ($values[$key] ?? '');
                        $inputId = 'setting-' . $key;
                        ?>
                        <div class="<?= $type === 'toggle' ? 'sm:col-span-1' : '' ?>">
                            <?php if ($type === 'toggle'): ?>
                                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-gray-100 p-3">
                                    <input id="<?= e($inputId) ?>" type="checkbox" name="<?= e($key) ?>" value="1"
                                           <?= $current === '1' ? 'checked' : '' ?>
                                           class="mt-0.5 size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                                    <span>
                                        <span class="block text-sm text-gray-800"><?= e($definition['label'] ?? $key) ?></span>
                                        <?php if (!empty($definition['help'])): ?>
                                            <span class="mt-0.5 block text-[11px] leading-5 text-gray-400"><?= e($definition['help']) ?></span>
                                        <?php endif; ?>
                                    </span>
                                </label>
                            <?php else: ?>
                                <label class="pb-label" for="<?= e($inputId) ?>"><?= e($definition['label'] ?? $key) ?></label>
                                <?php if ($type === 'select'): ?>
                                    <select id="<?= e($inputId) ?>" name="<?= e($key) ?>" class="pb-select">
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
                                           class="pb-input" value="<?= e($current) ?>">
                                <?php else: ?>
                                    <input id="<?= e($inputId) ?>" name="<?= e($key) ?>" class="pb-input" value="<?= e($current) ?>"
                                           dir="<?= $key === 'allowed_font_weights' || $key === 'cooldown_steps_5xx' ? 'ltr' : 'auto' ?>">
                                <?php endif; ?>
                                <?php if (!empty($definition['help'])): ?>
                                    <p class="mt-1 text-[11px] leading-5 text-gray-400"><?= e($definition['help']) ?></p>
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
</div>
