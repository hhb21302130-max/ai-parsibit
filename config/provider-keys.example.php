<?php

declare(strict_types=1);

/**
 * کلیدهای API سرویس‌دهنده‌ها — نسخه نمونه.
 *
 * این فایل را کپی کنید به config/provider-keys.local.php (که در .gitignore است)
 * و کلیدهای واقعی را آنجا قرار دهید. سپس دستور «php bin/seed.php --keys» را اجرا کنید.
 * کلیدها در دیتابیس به‌صورت رمزنگاری‌شده AES-256-GCM ذخیره می‌شوند.
 */
return [
    'groq' => [
        ['label' => 'کلید اصلی', 'key' => 'gsk_xxxxxxxxxxxxxxxxxxxxxxxx'],
    ],
    'cloudflare' => [
        [
            'label' => 'کلید اصلی',
            'key' => 'your-cloudflare-api-token',
            'extra' => ['account_id' => 'your-account-id'],
        ],
    ],
    'google-ai-studio' => [
        ['label' => 'کلید اصلی', 'key' => 'AIza...'],
    ],
];
