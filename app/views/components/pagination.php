<?php
/**
 * صفحه‌بندی ساده
 * @var array{page:int, pages:int, total:int, from:int, to:int, per_page:int} $paginator
 * @var array<string, mixed> $query پارامترهای جاری برای حفظ فیلترها
 */
$paginator = $paginator ?? ['page' => 1, 'pages' => 1, 'total' => 0, 'from' => 0, 'to' => 0, 'per_page' => 20];
$query = $query ?? $_GET;
$page = (int) ($paginator['page'] ?? 1);
$pages = (int) ($paginator['pages'] ?? 1);

$link = static function (int $target) use ($query): string {
    unset($query['_token']);
    $query['page'] = $target;
    return url(current_path()) . '?' . http_build_query($query);
};
?>
<?php if ($pages > 1): ?>
    <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-4 py-3 text-sm">
        <p class="text-xs text-gray-500">
            نمایش <?= fa_digits((string) $paginator['from']) ?> تا <?= fa_digits((string) $paginator['to']) ?>
            از <?= fa_digits((string) $paginator['total']) ?> مورد
        </p>
        <div class="flex items-center gap-1">
            <a href="<?= e($link(max(1, $page - 1))) ?>"
               class="rounded-lg border border-gray-200 px-3 py-1.5 text-gray-600 transition hover:border-brand-300 hover:text-brand-600 <?= $page <= 1 ? 'pointer-events-none opacity-40' : '' ?>">
                قبلی
            </a>
            <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
                <a href="<?= e($link($i)) ?>"
                   class="rounded-lg border px-3 py-1.5 transition <?= $i === $page ? 'border-brand-500 bg-brand-500 text-white' : 'border-gray-200 text-gray-600 hover:border-brand-300 hover:text-brand-600' ?>">
                    <?= fa_digits((string) $i) ?>
                </a>
            <?php endfor; ?>
            <a href="<?= e($link(min($pages, $page + 1))) ?>"
               class="rounded-lg border border-gray-200 px-3 py-1.5 text-gray-600 transition hover:border-brand-300 hover:text-brand-600 <?= $page >= $pages ? 'pointer-events-none opacity-40' : '' ?>">
                بعدی
            </a>
        </div>
    </nav>
<?php endif; ?>
