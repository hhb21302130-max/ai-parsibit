<?php
/** پیام‌های فلش (نتیجه عملیات) */
$flashes = \App\Support\Session::consumeFlash();

$styles = [
    'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'error' => 'border-rose-200 bg-rose-50 text-rose-800',
    'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
    'info' => 'border-brand-200 bg-brand-50 text-brand-800',
];
$icons = ['success' => 'check', 'error' => 'warning', 'warning' => 'warning', 'info' => 'dot'];
?>
<?php if ($flashes !== []): ?>
    <div class="pointer-events-none fixed inset-x-0 bottom-5 z-50 flex flex-col items-center gap-2 px-4" id="pb-flashes">
        <?php foreach ($flashes as $flash):
            $type = (string) ($flash['type'] ?? 'info');
            $type = isset($styles[$type]) ? $type : 'info';
            ?>
            <div class="pointer-events-auto flex w-full max-w-xl items-start gap-2 rounded-xl border px-4 py-3 text-sm shadow-sm <?= $styles[$type] ?>"
                 data-flash>
                <span class="mt-0.5">
                    <?= \App\Support\View::capture('components/icon', ['name' => $icons[$type], 'size' => 18]) ?>
                </span>
                <p class="flex-1 leading-6"><?= e($flash['message'] ?? '') ?></p>
                <button type="button" class="rounded-md p-1 opacity-60 transition hover:opacity-100" aria-label="بستن"
                        onclick="this.closest('[data-flash]').remove()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
