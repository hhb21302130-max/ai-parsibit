<?php
/**
 * لوگوی پارسی بیت (SVG درون‌خطی)
 * @var bool|null $withText
 * @var string|null $textClass
 */
$withText = $withText ?? true;
$textClass = $textClass ?? 'text-base font-semibold text-gray-900';
?>
<span class="inline-flex items-center gap-2">
    <span class="grid size-9 place-items-center rounded-xl bg-brand-500 text-white shadow-sm">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 3.2 13.7 9l5.8 1.7-5.8 1.7L12 18.2 10.3 12.4 4.5 10.7 10.3 9 12 3.2Z" fill="white"/>
            <circle cx="6.6" cy="18.6" r="1.25" fill="white"/>
            <circle cx="12" cy="18.6" r="1.25" fill="white"/>
            <circle cx="17.4" cy="18.6" r="1.25" fill="white"/>
        </svg>
    </span>
    <?php if ($withText): ?>
        <span class="<?= e($textClass) ?>">پارسی‌بیت <span class="text-brand-500">AI</span></span>
    <?php endif; ?>
</span>
