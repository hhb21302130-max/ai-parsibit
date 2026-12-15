<?php
/**
 * لاگ درخواست‌ها
 * @var array{items:array<int,array<string,mixed>>, total:int, page:int, pages:int, from:int, to:int, per_page:int} $logs
 * @var array<string, mixed> $filters
 * @var array<int, array<string, mixed>> $providers
 */
use App\Support\View;
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black">لاگ درخواست‌ها</h1>
            <p class="mt-1 text-xs text-black">
                <?= fa_digits((string) $logs['total']) ?> درخواست ثبت شده — پرامپت، پاسخ، مدل، کاربر و زمان شمسی
            </p>
        </div>
    </div>

    <form method="get" action="<?= e(url('/panel/logs')) ?>" class="pb-card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label class="pb-label text-[11px]" for="f-source">منبع</label>
            <select id="f-source" name="source" class="pb-select !py-2 text-xs">
                <option value="">همه</option>
                <option value="chat" <?= ($filters['source'] ?? '') === 'chat' ? 'selected' : '' ?>>چت</option>
                <option value="api" <?= ($filters['source'] ?? '') === 'api' ? 'selected' : '' ?>>API</option>
            </select>
        </div>
        <div>
            <label class="pb-label text-[11px]" for="f-status">وضعیت</label>
            <select id="f-status" name="status" class="pb-select !py-2 text-xs">
                <option value="">همه</option>
                <option value="success" <?= ($filters['status'] ?? '') === 'success' ? 'selected' : '' ?>>موفق</option>
                <option value="error" <?= ($filters['status'] ?? '') === 'error' ? 'selected' : '' ?>>خطا</option>
            </select>
        </div>
        <div>
            <label class="pb-label text-[11px]" for="f-provider">سرویس‌دهنده</label>
            <select id="f-provider" name="provider_id" class="pb-select !py-2 text-xs">
                <option value="">همه</option>
                <?php foreach ($providers as $provider): ?>
                    <option value="<?= (int) $provider['id'] ?>" <?= (int) ($filters['provider_id'] ?? 0) === (int) $provider['id'] ? 'selected' : '' ?>>
                        <?= e($provider['name_fa']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="pb-label text-[11px]" for="f-q">جستجو در متن</label>
            <input id="f-q" name="q" class="pb-input !py-2 text-xs" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="بخشی از پرامپت یا پاسخ">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="pb-btn-primary !py-2 text-xs">فیلتر</button>
            <a href="<?= e(url('/panel/logs')) ?>" class="pb-btn-ghost !py-2 text-xs">پاک‌سازی</a>
        </div>
    </form>

    <section class="pb-card overflow-hidden">
        <div class="pb-scroll-x">
            <table class="pb-table">
                <thead>
                <tr>
                    <th>زمان</th>
                    <th>کاربر</th>
                    <th>منبع</th>
                    <th>مدل</th>
                    <th>پرامپت</th>
                    <th>توکن</th>
                    <th>مدت</th>
                    <th>وضعیت</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php if ($logs['items'] === []): ?>
                    <tr><td colspan="9" class="py-8 text-center text-xs text-black">لاگی با این فیلترها یافت نشد.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs['items'] as $log): ?>
                    <tr>
                        <td class="whitespace-nowrap text-[11px] text-black"><?= e(jdatetime((string) $log['created_at'])) ?></td>
                        <td class="text-[11px] text-black">
                            <?= e(trim((string) ($log['first_name'] ?? '') . ' ' . (string) ($log['last_name'] ?? ''))) ?: '—' ?>
                            <span dir="ltr" class="block text-[10px] text-black"><?= e((string) ($log['mobile'] ?? '')) ?></span>
                        </td>
                        <td class="text-[11px]"><?= $log['source'] === 'chat' ? 'چت' : 'API' ?></td>
                        <td><code dir="ltr" class="text-[10px] text-black"><?= e((string) $log['model_code']) ?></code></td>
                        <td class="max-w-64 truncate text-[11px] text-black"><?= e((string) $log['prompt_excerpt']) ?></td>
                        <td class="text-[11px] text-black"><?= fa_digits((string) ((int) $log['prompt_tokens'] + (int) $log['completion_tokens'])) ?></td>
                        <td class="text-[11px] text-black"><?= fa_digits((string) $log['duration_ms']) ?> ms</td>
                        <td>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] <?= $log['status'] === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' ?>">
                                <?= $log['status'] === 'success' ? 'موفق' : 'خطا' ?>
                            </span>
                        </td>
                        <td class="text-left">
                            <a href="<?= e(url('/panel/logs/' . $log['id'])) ?>" class="pb-icon-btn" title="جزئیات" aria-label="جزئیات">
                                <?= View::capture('components/icon', ['name' => 'eye', 'size' => 15]) ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= View::capture('components/pagination', ['paginator' => $logs, 'query' => $filters]) ?>
    </section>
</div>
