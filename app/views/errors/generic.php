<?php
/** @var int $status @var string $message */
$status = (int) ($status ?? 500);
$message = (string) ($message ?? 'خطای نامشخص');
?>
<section class="pb-section">
    <div class="pb-container">
        <div class="mx-auto max-w-lg pb-card-pad text-center">
            <p class="text-5xl font-bold text-brand-500"><?= fa_digits((string) $status) ?></p>
            <h1 class="mt-4 text-lg font-semibold text-gray-900"><?= e($message) ?></h1>
            <p class="mt-2 text-xs leading-6 text-gray-500">
                اگر مشکل ادامه داشت با پشتیبانی پارسی بیت تماس بگیرید.
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-2">
                <a href="<?= e(url('/')) ?>" class="pb-btn-primary text-xs">صفحه اصلی</a>
                <a href="<?= e(url('/panel')) ?>" class="pb-btn-ghost text-xs">پنل کاربری</a>
            </div>
        </div>
    </div>
</section>
