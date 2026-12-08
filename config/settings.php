<?php

declare(strict_types=1);

/**
 * تنظیمات قابل ویرایش از پنل مدیریت.
 * مقدار پیش‌فرض هر کلید در جدول settings ذخیره می‌شود و در صورت نبود، از همین‌جا خوانده می‌شود.
 */
return [
    'defaults' => [
        // عمومی
        'registration_open' => '1',
        'default_chat_daily_limit' => '10',
        'default_api_daily_limit' => '10',

        // ظاهر
        'default_font_weight' => '400',
        'allowed_font_weights' => '300,400,500,600,700',
        'show_landing_models' => '1',

        // محدودیت‌ها
        'max_input_chars' => '8000',
        'max_output_tokens' => '2048',
        'max_attempts' => '4',
        'allow_direct_model_access' => '0',
        'stream_enabled' => '1',
        'history_messages_limit' => '40',

        // مسیریابی و پایداری
        'connect_timeout' => '5',
        'ttfb_timeout' => '15',
        'stall_timeout' => '20',
        'nonstream_timeout' => '60',
        'cooldown_seconds_429' => '60',
        'cooldown_seconds_daily_quota' => '360',
        'cooldown_steps_5xx' => '2,5,15,60',
    ],

    'schema' => [
        'general' => [
            'title' => 'تنظیمات عمومی',
            'items' => [
                'registration_open' => [
                    'label' => 'امکان ثبت‌نام کاربر جدید',
                    'type' => 'toggle',
                    'help' => 'در صورت غیرفعال بودن، صفحه ثبت‌نام بسته می‌شود.',
                ],
                'default_chat_daily_limit' => [
                    'label' => 'سهمیه روزانه چت کاربر جدید',
                    'type' => 'number',
                    'min' => 0,
                    'help' => 'تعداد پیام مجاز در صفحه چت برای هر کاربر در هر روز.',
                ],
                'default_api_daily_limit' => [
                    'label' => 'سهمیه روزانه API کاربر جدید',
                    'type' => 'number',
                    'min' => 0,
                    'help' => 'تعداد درخواست مجاز به /v1/chat/completions در هر روز.',
                ],
                'show_landing_models' => [
                    'label' => 'نمایش لیست مدل‌ها در صفحه اصلی',
                    'type' => 'toggle',
                ],
            ],
        ],
        'limits' => [
            'title' => 'محدودیت درخواست',
            'items' => [
                'max_input_chars' => [
                    'label' => 'حداکثر کاراکتر ورودی',
                    'type' => 'number',
                    'min' => 500,
                ],
                'max_output_tokens' => [
                    'label' => 'حداکثر توکن خروجی',
                    'type' => 'number',
                    'min' => 64,
                ],
                'max_attempts' => [
                    'label' => 'حداکثر تلاش مجدد (Failover)',
                    'type' => 'number',
                    'min' => 1,
                    'max' => 10,
                ],
                'allow_direct_model_access' => [
                    'label' => 'اجازه فراخوانی مستقیم نام مدل واقعی',
                    'type' => 'toggle',
                    'help' => 'در صورت غیرفعال بودن، کاربران فقط می‌توانند از مدل‌های مجازی (دسته‌ها) استفاده کنند.',
                ],
                'stream_enabled' => [
                    'label' => 'پشتیبانی از استریم پاسخ (SSE)',
                    'type' => 'toggle',
                ],
                'history_messages_limit' => [
                    'label' => 'حداکثر پیام تاریخچه در هر درخواست',
                    'type' => 'number',
                    'min' => 2,
                    'max' => 200,
                ],
            ],
        ],
        'appearance' => [
            'title' => 'ظاهر و فونت',
            'items' => [
                'default_font_weight' => [
                    'label' => 'وزن پیش‌فرض فونت (کاربران جدید)',
                    'type' => 'select',
                    'options' => ['300' => 'نازک ۳۰۰', '400' => 'معمولی ۴۰۰', '500' => 'متوسط ۵۰۰', '600' => 'نیمه‌ضخیم ۶۰۰', '700' => 'ضخیم ۷۰۰'],
                ],
                'allowed_font_weights' => [
                    'label' => 'وزن‌های مجاز فونت',
                    'type' => 'text',
                    'help' => 'با کاما جدا کنید. مثلاً: 300,400,500,600,700',
                ],
            ],
        ],
        'routing' => [
            'title' => 'مسیریابی، تایم‌اوت و Cooldown',
            'items' => [
                'connect_timeout' => ['label' => 'تایم‌اوت اتصال (ثانیه)', 'type' => 'number', 'min' => 1, 'max' => 30],
                'ttfb_timeout' => ['label' => 'تایم‌اوت اولین بایت (ثانیه)', 'type' => 'number', 'min' => 3, 'max' => 120],
                'stall_timeout' => ['label' => 'توقف میان استریم (ثانیه)', 'type' => 'number', 'min' => 5, 'max' => 120],
                'nonstream_timeout' => ['label' => 'تایم‌اوت کل در حالت غیر استریم (ثانیه)', 'type' => 'number', 'min' => 10, 'max' => 300],
                'cooldown_seconds_429' => ['label' => 'مدت Cooldown خطای 429 (ثانیه)', 'type' => 'number', 'min' => 10],
                'cooldown_seconds_daily_quota' => ['label' => 'مدت Cooldown اتمام سهمیه روزانه (دقیقه)', 'type' => 'number', 'min' => 10],
                'cooldown_steps_5xx' => [
                    'label' => 'پله‌های Cooldown خطای ۵xx (دقیقه)',
                    'type' => 'text',
                    'help' => 'به ترتیب افزایش خطاهای متوالی؛ مثلاً 2,5,15,60',
                ],
            ],
        ],
    ],
];
