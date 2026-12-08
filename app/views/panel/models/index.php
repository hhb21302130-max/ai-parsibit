<?php
/**
 * لیست مدل‌ها
 * @var array{items:array<int,array<string,mixed>>, total:int, page:int, pages:int, from:int, to:int, per_page:int} $models
 * @var array<int, array<int, array<string, mixed>>> $categoryMap
 * @var array<int, array<string, mixed>> $providers
 * @var array<int, array<string, mixed>> $categories
 * @var array<string, mixed> $filters
 * @var array{total:int, healthy:int} $counts
 */
use App\Support\View;

$healthLabel = ['healthy' => 'سالم', 'cooldown' => 'در استراحت', 'disabled' => 'غیرفعال'];
$healthClass = [
    'healthy' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
    'cooldown' => 'border-amber-200 bg-amber-50 text-amber-700',
    'disabled' => 'border-rose-200 bg-rose-50 text-rose-700',
];
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-gray-900">لیست مدل‌ها</h1>
            <p class="mt-1 text-xs text-gray-500">
                <?= fa_digits((string) $counts['total']) ?> مدل ثبت شده · <?= fa_digits((string) $counts['healthy']) ?> سالم
            </p>
        </div>
        <a href="<?= e(url('/panel/models/create')) ?>" class="pb-btn-primary text-xs">
            <?= View::capture('components/icon', ['name' => 'plus', 'size' => 16]) ?>
            افزودن مدل
        </a>
    </div>

    <form method="get" action="<?= e(url('/panel/models')) ?>" class="pb-card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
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
            <label class="pb-label text-[11px]" for="f-category">دسته</label>
            <select id="f-category" name="category_id" class="pb-select !py-2 text-xs">
                <option value="">همه دسته‌ها</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) ($filters['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name_fa']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="pb-label text-[11px]" for="f-health">وضعیت</label>
            <select id="f-health" name="health" class="pb-select !py-2 text-xs">
                <option value="">همه</option>
                <?php foreach ($healthLabel as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= ($filters['health'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="pb-label text-[11px]" for="f-q">جستجو</label>
            <input id="f-q" name="q" class="pb-input !py-2 text-xs" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="شناسه یا نام مدل">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="pb-btn-primary !py-2 text-xs">اعمال فیلتر</button>
            <a href="<?= e(url('/panel/models')) ?>" class="pb-btn-ghost !py-2 text-xs">پاک‌سازی</a>
        </div>
    </form>

    <section class="pb-card overflow-hidden">
        <div class="pb-scroll-x">
            <table class="pb-table">
                <thead>
                <tr>
                    <th>مدل</th>
                    <th>سرویس‌دهنده</th>
                    <th>دسته‌ها</th>
                    <th>قابلیت‌ها</th>
                    <th>کانتکست</th>
                    <th>وضعیت</th>
                    <th class="text-left">عملیات</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($models['items'] === []): ?>
                    <tr><td colspan="7" class="py-8 text-center text-xs text-gray-500">مدلی با این فیلترها یافت نشد.</td></tr>
                <?php endif; ?>
                <?php foreach ($models['items'] as $model): ?>
                    <tr>
                        <td>
                            <p class="text-xs font-medium text-gray-900"><?= e($model['display_name_fa'] !== '' ? $model['display_name_fa'] : $model['display_name']) ?></p>
                            <p dir="ltr" class="mt-0.5 text-left text-[10px] text-gray-400"><?= e($model['model_code']) ?></p>
                        </td>
                        <td class="text-xs text-gray-600"><?= e($model['provider_name']) ?></td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                <?php foreach (($categoryMap[(int) $model['id']] ?? []) as $category): ?>
                                    <span class="rounded-md bg-brand-50 px-1.5 py-0.5 text-[10px] text-brand-700" title="اولویت <?= fa_digits((string) $category['priority']) ?>">
                                        <?= e($category['name_fa']) ?>
                                    </span>
                                <?php endforeach; ?>
                                <?php if (($categoryMap[(int) $model['id']] ?? []) === []): ?>
                                    <span class="text-[10px] text-gray-400">—</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-1 text-[10px]">
                                <?php if ((int) $model['supports_json'] === 1): ?><span class="pb-chip">JSON</span><?php endif; ?>
                                <?php if ((int) $model['supports_stream'] === 1): ?><span class="pb-chip">استریم</span><?php endif; ?>
                                <?php if ((int) $model['is_direct'] === 1): ?><span class="pb-chip">مستقیم</span><?php endif; ?>
                            </div>
                        </td>
                        <td class="text-[11px] text-gray-500"><?= $model['context_window'] > 0 ? fa_digits((string) $model['context_window']) : '—' ?></td>
                        <td>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] <?= $healthClass[$model['health_status']] ?? $healthClass['healthy'] ?>">
                                <?= e($healthLabel[$model['health_status']] ?? $model['health_status']) ?>
                            </span>
                            <?php if ((int) $model['is_active'] !== 1): ?><span class="text-[10px] text-gray-400">(غیرفعال)</span><?php endif; ?>
                        </td>
                        <td>
                            <div class="flex flex-col items-end gap-1">
                                <div class="flex items-center gap-2">
                                    <button type="button" class="text-[11px] text-brand-600 hover:text-brand-700"
                                            data-test-model="<?= (int) $model['id'] ?>">تست سریع</button>
                                    <a href="<?= e(url('/panel/models/' . $model['id'] . '/edit')) ?>" class="text-[11px] text-gray-600 hover:text-gray-900">ویرایش</a>
                                    <form method="post" action="<?= e(url('/panel/models/' . $model['id'] . '/delete')) ?>"
                                          onsubmit="return confirm('این مدل حذف شود؟');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="text-[11px] text-rose-600 hover:text-rose-700">حذف</button>
                                    </form>
                                </div>
                                <div class="max-w-64 text-[10px]" data-model-result="<?= (int) $model['id'] ?>"></div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= View::capture('components/pagination', ['paginator' => $models, 'query' => $filters]) ?>
    </section>
</div>
