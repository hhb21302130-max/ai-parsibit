<?php
/**
 * لیست مدل‌ها
 * @var array{items:array<int,array<string,mixed>>, total:int, page:int, pages:int, from:int, to:int, per_page:int} $models
 * @var array<int, array<int, array<string, mixed>>> $categoryMap
 * @var array<int, array<string, mixed>> $providers
 * @var array<int, array<string, mixed>> $categories
 * @var array<int, array<string, mixed>> $modelInfo
 * @var array<int, array<string, mixed>> $quotaMap
 * @var array<string, mixed> $filters
 * @var array{total:int, healthy:int} $counts
 */
use App\Support\View;

$modelInfo = $modelInfo ?? [];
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
            <h1 class="text-lg font-semibold text-black">لیست مدل‌ها</h1>
            <p class="mt-1 text-xs text-black">
                <?= fa_digits((string) $counts['total']) ?> مدل ثبت شده · <?= fa_digits((string) $counts['healthy']) ?> سالم
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="post" action="<?= e(url('/panel/models/refresh-catalog')) ?>"
                  onsubmit="return confirm('کاتالوگ پیش‌فرض به‌روزرسانی شود؟ مدل‌های بازنشسته غیرفعال و خطاهای موقت پاک می‌شوند.');">
                <?= csrf_field() ?>
                <button type="submit" class="pb-btn-soft text-xs">
                    <?= View::capture('components/icon', ['name' => 'refresh', 'size' => 16]) ?>
                    به‌روزرسانی کاتالوگ و رفع خطا
                </button>
            </form>
            <a href="<?= e(url('/panel/models/create')) ?>" class="pb-btn-primary text-xs">
                <?= View::capture('components/icon', ['name' => 'plus', 'size' => 16]) ?>
                افزودن مدل
            </a>
        </div>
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
                    <tr><td colspan="7" class="py-8 text-center text-xs text-black">مدلی با این فیلترها یافت نشد.</td></tr>
                <?php endif; ?>
                <?php foreach ($models['items'] as $model): ?>
                    <tr>
                        <td>
                            <p class="text-xs font-medium text-black"><?= e($model['display_name_fa'] !== '' ? $model['display_name_fa'] : $model['display_name']) ?></p>
                            <p dir="ltr" class="mt-0.5 text-left text-[10px] text-black"><?= e($model['model_code']) ?></p>
                        </td>
                        <td class="text-xs text-black"><?= e($model['provider_name']) ?></td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                <?php foreach (($categoryMap[(int) $model['id']] ?? []) as $category): ?>
                                    <span class="rounded-md bg-brand-50 px-1.5 py-0.5 text-[10px] text-brand-700" title="اولویت <?= fa_digits((string) $category['priority']) ?>">
                                        <?= e($category['name_fa']) ?>
                                    </span>
                                <?php endforeach; ?>
                                <?php if (($categoryMap[(int) $model['id']] ?? []) === []): ?>
                                    <span class="text-[10px] text-black">—</span>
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
                        <td class="text-[11px] text-black"><?= $model['context_window'] > 0 ? fa_digits((string) $model['context_window']) : '—' ?></td>
                        <td>
                            <?php if ((int) $model['is_active'] !== 1): ?>
                                <span class="rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[10px] text-rose-700">غیرفعال</span>
                            <?php else: ?>
                                <span class="rounded-full border px-2 py-0.5 text-[10px] <?= $healthClass[$model['health_status']] ?? $healthClass['healthy'] ?>">
                                    <?= e($healthLabel[$model['health_status']] ?? $model['health_status']) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="flex flex-col items-end gap-1">
                                <div class="flex items-center gap-1.5">
                                    <button type="button" class="pb-icon-btn" title="اطلاعات کامل مدل"
                                            aria-label="اطلاعات مدل" data-model-info="<?= (int) $model['id'] ?>">
                                        <?= View::capture('components/icon', ['name' => 'info', 'size' => 15]) ?>
                                    </button>
                                    <button type="button" class="pb-icon-btn" title="سهمیه و مصرف مدل"
                                            aria-label="سهمیه مدل" data-model-quota="<?= (int) $model['id'] ?>">
                                        <?= View::capture('components/icon', ['name' => 'chart', 'size' => 15]) ?>
                                    </button>
                                    <?php if ((int) $model['is_active'] === 1): ?>
                                        <button type="button" class="pb-icon-btn" title="تست سریع مدل"
                                                aria-label="تست سریع مدل" data-test-model="<?= (int) $model['id'] ?>">
                                            <?= View::capture('components/icon', ['name' => 'bolt', 'size' => 15]) ?>
                                        </button>
                                    <?php else: ?>
                                        <span class="grid size-8 place-items-center rounded-lg border border-dashed border-gray-200 text-gray-400"
                                              title="برای تست، ابتدا مدل را از ویرایش فعال کنید.">
                                            <?= View::capture('components/icon', ['name' => 'bolt', 'size' => 15]) ?>
                                        </span>
                                    <?php endif; ?>
                                    <a href="<?= e(url('/panel/models/' . $model['id'] . '/edit')) ?>"
                                       class="pb-icon-btn" title="ویرایش" aria-label="ویرایش">
                                        <?= View::capture('components/icon', ['name' => 'edit', 'size' => 15]) ?>
                                    </a>
                                    <form method="post" action="<?= e(url('/panel/models/' . $model['id'] . '/delete')) ?>"
                                          onsubmit="return confirm('این مدل حذف شود؟');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="pb-icon-btn-danger" title="حذف" aria-label="حذف">
                                            <?= View::capture('components/icon', ['name' => 'trash', 'size' => 15]) ?>
                                        </button>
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

    <script type="application/json" id="model-info-data"><?= json_encode($modelInfo, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <script type="application/json" id="quota-info-data"><?= json_encode($quotaMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?= View::capture('components/modal', ['id' => 'model-info-modal', 'title' => 'اطلاعات مدل']) ?>
    <?= View::capture('components/modal', ['id' => 'quota-info-modal', 'title' => 'سهمیه مدل']) ?>
</div>
