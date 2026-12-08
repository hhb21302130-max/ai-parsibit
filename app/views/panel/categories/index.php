<?php
/**
 * لیست دسته‌ها (مدل‌های مجازی)
 * @var array<int, array<string, mixed>> $categories
 */
use App\Support\View;
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-gray-900">دسته‌بندی مدل‌ها</h1>
            <p class="mt-1 text-xs text-gray-500">
                کلاینت‌ها فقط نام این دسته‌ها را ارسال می‌کنند و موتور مسیریابی بهترین مدل سالم را انتخاب می‌کند.
            </p>
        </div>
        <a href="<?= e(url('/panel/categories/create')) ?>" class="pb-btn-primary text-xs">
            <?= View::capture('components/icon', ['name' => 'plus', 'size' => 16]) ?>
            افزودن دسته
        </a>
    </div>

    <section class="pb-card overflow-hidden">
        <div class="pb-scroll-x">
            <table class="pb-table">
                <thead>
                <tr>
                    <th>نام فارسی</th>
                    <th>شناسه (slug)</th>
                    <th>مدل‌ها</th>
                    <th>ترتیب</th>
                    <th>وضعیت</th>
                    <th class="text-left">عملیات</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($categories === []): ?>
                    <tr><td colspan="6" class="py-8 text-center text-xs text-gray-500">دسته‌ای ثبت نشده است.</td></tr>
                <?php endif; ?>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td>
                            <p class="text-xs font-medium text-gray-900"><?= e($category['name_fa']) ?></p>
                            <p class="mt-0.5 max-w-md text-[11px] text-gray-500"><?= e($category['description']) ?></p>
                        </td>
                        <td><code dir="ltr" class="text-[11px] text-brand-700"><?= e($category['slug']) ?></code></td>
                        <td class="text-xs"><?= fa_digits((string) $category['models_count']) ?></td>
                        <td class="text-xs text-gray-500"><?= fa_digits((string) $category['sort_order']) ?></td>
                        <td>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] <?= (int) $category['is_active'] === 1 ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-gray-200 bg-gray-50 text-gray-500' ?>">
                                <?= (int) $category['is_active'] === 1 ? 'فعال' : 'غیرفعال' ?>
                            </span>
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-2">
                                <a href="<?= e(url('/panel/categories/' . $category['id'] . '/edit')) ?>" class="text-[11px] text-gray-600 hover:text-gray-900">ویرایش</a>
                                <form method="post" action="<?= e(url('/panel/categories/' . $category['id'] . '/delete')) ?>"
                                      onsubmit="return confirm('این دسته حذف شود؟');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="text-[11px] text-rose-600 hover:text-rose-700">حذف</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
