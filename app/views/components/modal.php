<?php
/**
 * مودال سبک مشترک (native dialog) — عنوان و متن با data-modal-* از دکمه پر می‌شود.
 * @var string $id
 * @var string|null $title
 */
$id = (string) ($id ?? 'pb-modal');
$title = (string) ($title ?? '');
?>
<dialog id="<?= e($id) ?>" class="pb-modal" data-modal aria-labelledby="<?= e($id) ?>-title">
    <div class="flex items-start justify-between gap-3 border-b border-gray-100 px-5 py-4">
        <h2 id="<?= e($id) ?>-title" data-modal-title class="text-sm font-semibold text-black"><?= e($title) ?></h2>
        <button type="button" data-modal-close class="grid size-8 shrink-0 place-items-center rounded-lg text-black transition hover:bg-gray-100" aria-label="بستن">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <div data-modal-body class="pb-modal-body whitespace-pre-line text-sm leading-7 text-black"></div>
</dialog>
