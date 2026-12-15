<?php

declare(strict_types=1);

/**
 * پیکربندی عمومی پروژه.
 * مقادیر قابل تغییر در محیط، از فایل .env خوانده می‌شوند (بدون وابستگی به کتابخانه).
 */
return [
    'name' => 'هوش مصنوعی پارسی بیت',
    'brand' => 'پارسی بیت',
    'tagline' => 'API رایگان هوش مصنوعی پارسی بیت',
    'env' => getenv('APP_ENV') ?: 'production',
    'debug' => (bool) (getenv('APP_DEBUG') ?: false),
    'url' => rtrim(getenv('APP_URL') ?: 'https://ai.parsibit.ir', '/'),
    'base_path' => rtrim((string) (getenv('APP_BASE_PATH') ?: ''), '/'),
    'timezone' => 'Asia/Tehran',
    'support_mobile' => '021-00000000',
    'support_email' => 'support@parsibit.ir',
    'docs_url' => '/docs/API.md',

    'session' => [
        'name' => getenv('SESSION_NAME') ?: 'pbsid',
        // مدت اعتبار نشست فعال (ثانیه) — پیش‌فرض ۷ روز
        'lifetime' => 60 * 60 * 24 * 7,
        // «ورود کش‌شده» با کوکی امن — پیش‌فرض ۳۰ روز
        'remember_cookie' => 'pb_remember',
        'remember_lifetime' => 60 * 60 * 24 * 30,
    ],

    'security' => [
        'force_https' => (bool) (getenv('FORCE_HTTPS') ?? true),
        'security_headers' => true,
        'login_max_attempts' => 8,
        'login_lock_seconds' => 900,
        'password_min_length' => 8,
    ],

    /*
     | تعرفه‌ها (فقط برای نمایش در سایت و ساخت طرح پیش‌فرض کاربران)
     | سهمیه واقعی هر کاربر در جدول users قابل تغییر است.
     */
    'plans' => [
        'free' => [
            'key' => 'free',
            'title' => 'رایگان',
            'panel_title' => 'ساده',
            'price' => 0,
            'price_label' => '۰ تومان',
            'period' => 'برای همیشه',
            'daily_limit' => 10,
            'daily_label' => 'روزانه ۱۰ درخواست',
            'features' => [
                'چت آماده داخل پنل',
                'API سازگار با OpenAI',
                'دسترسی به همه مدل‌های آماده',
                'استریم پاسخ (SSE)',
                '۱۰ درخواست چت و ۱۰ درخواست API در روز',
                'نمایش و کپی دوباره کلید API',
            ],
        ],
        'monthly' => [
            'key' => 'monthly',
            'title' => 'ماهانه',
            'panel_title' => 'ماهانه',
            'price' => 500000,
            'price_label' => '۵۰۰٬۰۰۰ تومان',
            'period' => 'ماهانه',
            'daily_limit' => 100,
            'daily_label' => 'روزانه ۱۰۰ درخواست',
            'features' => [
                'همه امکانات طرح رایگان',
                '۱۰۰ درخواست چت و API در روز',
                'اولویت بالاتر در مسیریابی',
                'پشتیبانی اختصاصی',
                'مناسب استفاده روزانه تیم و محصول',
            ],
            'featured' => true,
        ],
    ],
];
