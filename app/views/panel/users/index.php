<?php
/**
 * لیست کاربران
 * @var array{items:array<int,array<string,mixed>>, total:int, page:int, pages:int, from:int, to:int, per_page:int} $users
 * @var array<string, mixed> $filters
 */
use App\Support\View;
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black">کاربران</h1>
            <p class="mt-1 text-xs text-black"><?= fa_digits((string) $users['total']) ?> کاربر ثبت شده</p>
        </div>
        <a href="<?= e(url('/panel/users/create')) ?>" class="pb-btn-primary text-xs">
            <?= View::capture('components/icon', ['name' => 'plus', 'size' => 16]) ?>
            افزودن کاربر
        </a>
    </div>

    <form method="get" action="<?= e(url('/panel/users')) ?>" class="pb-card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label class="pb-label text-[11px]" for="f-q">جستجو</label>
            <input id="f-q" name="q" class="pb-input !py-2 text-xs" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="موبایل یا نام">
        </div>
        <div>
            <label class="pb-label text-[11px]" for="f-role">سمت</label>
            <select id="f-role" name="role" class="pb-select !py-2 text-xs">
                <option value="">همه</option>
                <option value="user" <?= ($filters['role'] ?? '') === 'user' ? 'selected' : '' ?>>کاربر</option>
                <option value="admin" <?= ($filters['role'] ?? '') === 'admin' ? 'selected' : '' ?>>مدیر</option>
            </select>
        </div>
        <div>
            <label class="pb-label text-[11px]" for="f-active">وضعیت</label>
            <select id="f-active" name="is_active" class="pb-select !py-2 text-xs">
                <option value="">همه</option>
                <option value="1" <?= ($filters['is_active'] ?? '') === '1' ? 'selected' : '' ?>>فعال</option>
                <option value="0" <?= ($filters['is_active'] ?? '') === '0' ? 'selected' : '' ?>>غیرفعال</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="pb-btn-primary !py-2 text-xs">فیلتر</button>
            <a href="<?= e(url('/panel/users')) ?>" class="pb-btn-ghost !py-2 text-xs">پاک‌سازی</a>
        </div>
    </form>

    <section class="pb-card overflow-hidden">
        <div class="pb-scroll-x">
            <table class="pb-table">
                <thead>
                <tr>
                    <th>نام</th>
                    <th>موبایل</th>
                    <th>سمت</th>
                    <th>طرح</th>
                    <th>سهمیه (چت / API)</th>
                    <th>آخرین ورود</th>
                    <th>وضعیت</th>
                    <th class="text-left">عملیات</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($users['items'] === []): ?>
                    <tr><td colspan="8" class="py-8 text-center text-xs text-black">کاربری یافت نشد.</td></tr>
                <?php endif; ?>
                <?php foreach ($users['items'] as $user): ?>
                    <tr>
                        <td class="text-xs font-medium text-black"><?= e(trim($user['first_name'] . ' ' . $user['last_name'])) ?></td>
                        <td dir="ltr" class="text-left text-[11px] text-black"><?= e($user['mobile']) ?></td>
                        <td class="text-[11px]"><?= $user['role'] === 'admin' ? 'مدیر سیستم' : 'کاربر' ?></td>
                        <td class="text-[11px]"><?= $user['plan'] === 'monthly' ? 'ماهانه' : 'رایگان' ?></td>
                        <td class="text-[11px] text-black"><?= fa_digits((string) $user['chat_daily_limit']) ?> / <?= fa_digits((string) $user['api_daily_limit']) ?></td>
                        <td class="whitespace-nowrap text-[11px] text-black"><?= $user['last_login_at'] ? e(jdatetime((string) $user['last_login_at'])) : '—' ?></td>
                        <td>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] <?= (int) $user['is_active'] === 1 ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-gray-200 bg-gray-50 text-black' ?>">
                                <?= (int) $user['is_active'] === 1 ? 'فعال' : 'غیرفعال' ?>
                            </span>
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="<?= e(url('/panel/users/' . $user['id'] . '/edit')) ?>"
                                   class="pb-icon-btn" title="ویرایش" aria-label="ویرایش">
                                    <?= View::capture('components/icon', ['name' => 'edit', 'size' => 15]) ?>
                                </a>
                                <?php if ((int) $user['is_active'] === 1): ?>
                                    <form method="post" action="<?= e(url('/panel/users/' . $user['id'] . '/delete')) ?>"
                                          onsubmit="return confirm('این کاربر غیرفعال شود؟');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="pb-icon-btn-danger" title="غیرفعال کردن" aria-label="غیرفعال کردن">
                                            <?= View::capture('components/icon', ['name' => 'trash', 'size' => 15]) ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= e(url('/panel/users/' . $user['id'] . '/activate')) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="pb-icon-btn" title="فعال‌سازی" aria-label="فعال‌سازی">
                                            <?= View::capture('components/icon', ['name' => 'check', 'size' => 15]) ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= View::capture('components/pagination', ['paginator' => $users, 'query' => $filters]) ?>
    </section>
</div>
