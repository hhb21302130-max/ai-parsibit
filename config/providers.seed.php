<?php

declare(strict_types=1);

/**
 * دادهٔ اولیه سرویس‌دهنده‌ها، مدل‌ها و دسته‌های (مدل‌های مجازی) پیش‌فرض.
 *
 * نکته: base_url بعضی از روترها ممکن است در آینده تغییر کند؛ همه مقادیر از پنل
 * «لیست سایت‌ها» قابل ویرایش است. کلیدهای API در این فایل قرار نمی‌گیرند؛
 * در فایل محلی config/provider-keys.local.php (خارج از گیت) تعریف می‌شوند.
 */
return [
    'providers' => [
        [
            'slug' => 'google-ai-studio',
            'name_fa' => 'گوگل استودیو (Google AI Studio)',
            'driver' => 'openai',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'site_url' => 'https://aistudio.google.com/',
            'sort_order' => 1,
            'models' => [
                ['code' => 'gemini-3.8-flash', 'name' => 'Gemini 3.8 Flash', 'name_fa' => 'جمینای ۳.۸ فلش', 'context' => 1048576, 'max_tokens' => 65536, 'json' => 1, 'cats' => ['auto' => 1, 'fast' => 2, 'persian' => 1, 'smart' => 2, 'json' => 1]],
                ['code' => 'gemini-3.5-flash-lite', 'name' => 'Gemini 3.5 Flash-Lite', 'name_fa' => 'جمینای ۳.۵ فلش لایت', 'context' => 1048576, 'max_tokens' => 65536, 'json' => 1, 'cats' => ['auto' => 2, 'fast' => 1, 'persian' => 2, 'json' => 2]],
                ['code' => 'gemini-3.6-flash', 'name' => 'Gemini 3.6 Flash', 'name_fa' => 'جمینای ۳.۶ فلش', 'context' => 1048576, 'max_tokens' => 65536, 'json' => 1, 'cats' => ['auto' => 3, 'persian' => 3, 'smart' => 3]],
            ],
        ],
        [
            'slug' => 'groq',
            'name_fa' => 'گراک (Groq)',
            'driver' => 'openai',
            'base_url' => 'https://api.groq.com/openai/v1',
            'site_url' => 'https://console.groq.com/',
            'sort_order' => 2,
            'models' => [
                ['code' => 'openai/gpt-oss-120b', 'name' => 'GPT OSS 120B', 'name_fa' => 'جی‌پی‌تی اواس‌اس ۱۲۰B', 'context' => 131072, 'max_tokens' => 32768, 'json' => 1, 'cats' => ['auto' => 1, 'fast' => 3, 'persian' => 2, 'smart' => 1]],
                ['code' => 'openai/gpt-oss-20b', 'name' => 'GPT OSS 20B', 'name_fa' => 'جی‌پی‌تی اواس‌اس ۲۰B', 'context' => 131072, 'max_tokens' => 32768, 'json' => 1, 'cats' => ['auto' => 3, 'fast' => 1, 'persian' => 4]],
                ['code' => 'qwen/qwen3.8-27b', 'name' => 'Qwen3.8 27B', 'name_fa' => 'کیوون ۳.۸ ۲۷B', 'context' => 262144, 'max_tokens' => 32768, 'json' => 1, 'cats' => ['auto' => 4, 'persian' => 3, 'smart' => 4]],
            ],
        ],
        [
            'slug' => 'sambanova',
            'name_fa' => 'سامبا نوا (SambaNova)',
            'driver' => 'openai',
            'base_url' => 'https://api.sambanova.ai/v1',
            'site_url' => 'https://cloud.sambanova.ai/apis',
            'sort_order' => 3,
            'models' => [
                ['code' => 'gpt-oss-120b', 'name' => 'GPT OSS 120B (SambaNova)', 'name_fa' => 'جی‌پی‌تی اواس‌اس ۱۲۰B', 'context' => 128000, 'max_tokens' => 32768, 'json' => 1, 'cats' => ['auto' => 5, 'persian' => 5, 'smart' => 5]],
                ['code' => 'DeepSeek-V3.1', 'name' => 'DeepSeek V3.1', 'name_fa' => 'دیپ‌سیک V3.1', 'context' => 128000, 'max_tokens' => 32768, 'json' => 1, 'cats' => ['auto' => 6, 'smart' => 4]],
                ['code' => 'MiniMax-M2.7', 'name' => 'MiniMax M2.7', 'name_fa' => 'مینی‌مکس M2.7', 'context' => 192000, 'max_tokens' => 32768, 'json' => 1, 'cats' => ['auto' => 7, 'persian' => 6, 'smart' => 6]],
            ],
        ],
        [
            'slug' => 'mistral',
            'name_fa' => 'میسترال (Mistral)',
            'driver' => 'openai',
            'base_url' => 'https://api.mistral.ai/v1',
            'site_url' => 'https://mistral.ai/',
            'sort_order' => 4,
            'models' => [
                ['code' => 'mistral-small-latest', 'name' => 'Mistral Small', 'name_fa' => 'میسترال اسمال', 'context' => 131072, 'json' => 1, 'is_active' => 0, 'notes' => 'پلن فعلی Mistral نیاز به اشتراک دارد؛ پس از فعال‌سازی اشتراک، مدل را از پنل فعال کنید.', 'cats' => ['auto' => 4, 'fast' => 4, 'json' => 3]],
                ['code' => 'mistral-large-latest', 'name' => 'Mistral Large', 'name_fa' => 'میسترال لارج', 'context' => 131072, 'json' => 1, 'is_active' => 0, 'notes' => 'پلن فعلی Mistral نیاز به اشتراک دارد.', 'cats' => ['smart' => 4, 'json' => 4]],
                ['code' => 'open-mistral-nemo', 'name' => 'Mistral Nemo', 'name_fa' => 'میسترال نمو', 'context' => 131072, 'json' => 1, 'is_active' => 0, 'notes' => 'پلن فعلی Mistral نیاز به اشتراک دارد.', 'cats' => ['fast' => 5, 'persian' => 5]],
            ],
        ],
        [
            'slug' => 'cloudflare',
            'name_fa' => 'کلادفلر (Cloudflare Workers AI)',
            'driver' => 'cloudflare',
            'base_url' => 'https://api.cloudflare.com/client/v4',
            'site_url' => 'https://cloudflare.com/',
            'sort_order' => 5,
            'extra' => ['account_id' => ''],
            'models' => [
                ['code' => '@cf/meta/llama-3.3-70b-instruct-fp8-fast', 'name' => 'Llama 3.3 70B Fast (Cloudflare)', 'name_fa' => 'لاما ۳.۳ ۷۰B کلادفلر', 'context' => 131072, 'json' => 0, 'cats' => ['auto' => 4, 'persian' => 4, 'fast' => 5]],
                ['code' => '@cf/meta/llama-4-scout-17b-16e-instruct', 'name' => 'Llama 4 Scout (Cloudflare)', 'name_fa' => 'لاما ۴ اسکات کلادفلر', 'context' => 131072, 'json' => 0, 'cats' => ['auto' => 6, 'persian' => 7, 'fast' => 6]],
                ['code' => '@cf/qwen/qwen3.8-27b', 'name' => 'Qwen3.8 27B (Cloudflare)', 'name_fa' => 'کیوون ۳.۸ ۲۷B کلادفلر', 'context' => 262144, 'json' => 0, 'cats' => ['auto' => 7, 'persian' => 8, 'smart' => 7]],
                ['code' => '@cf/qwen/qwen2.5-coder-32b-instruct', 'name' => 'Qwen2.5 Coder (Cloudflare)', 'name_fa' => 'کیوون کدر کلادفلر', 'context' => 32768, 'json' => 0, 'cats' => ['smart' => 6]],
            ],
        ],
        [
            'slug' => 'cohere',
            'name_fa' => 'کوهیر (Cohere)',
            'driver' => 'cohere',
            'base_url' => 'https://api.cohere.com/v2',
            'site_url' => 'https://dashboard.cohere.com/',
            'sort_order' => 6,
            'models' => [
                ['code' => 'command-a-03-2025', 'name' => 'Command A', 'name_fa' => 'کامند A', 'context' => 256000, 'json' => 1, 'cats' => ['auto' => 5, 'persian' => 5, 'smart' => 5]],
                ['code' => 'command-r-plus-08-2024', 'name' => 'Command R+', 'name_fa' => 'کامند R+', 'context' => 128000, 'json' => 1, 'cats' => ['auto' => 6, 'smart' => 6]],
                ['code' => 'command-r7b-12-2024', 'name' => 'Command R7B', 'name_fa' => 'کامند R7B', 'context' => 128000, 'json' => 1, 'cats' => ['fast' => 5]],
            ],
        ],
        [
            'slug' => 'requesty',
            'name_fa' => 'روتری (Requesty)',
            'driver' => 'openai',
            'base_url' => 'https://router.requesty.ai/v1',
            'site_url' => 'https://router.requesty.ai/',
            'sort_order' => 7,
            'models' => [
                ['code' => 'openai/gpt-4o-mini', 'name' => 'GPT-4o mini (Requesty)', 'name_fa' => 'جی‌پی‌تی ۴o مینی', 'context' => 128000, 'json' => 1, 'is_active' => 0, 'notes' => 'موجودی حساب Requesty کافی نیست؛ پس از شارژ، مدل را فعال کنید.', 'cats' => ['auto' => 7, 'json' => 5]],
                ['code' => 'google/gemini-3.8-flash', 'name' => 'Gemini 3.8 Flash (Requesty)', 'name_fa' => 'جمینای ۳.۸ فلش روتری', 'context' => 1048576, 'json' => 1, 'is_active' => 0, 'notes' => 'موجودی حساب Requesty کافی نیست.', 'cats' => ['auto' => 8, 'persian' => 7]],
                ['code' => 'anthropic/claude-sonnet-4.5', 'name' => 'Claude Sonnet 4.5 (Requesty)', 'name_fa' => 'کلود سانِت ۴.۵', 'context' => 200000, 'json' => 1, 'is_active' => 0, 'notes' => 'موجودی حساب Requesty کافی نیست.', 'cats' => ['smart' => 7]],
            ],
        ],
        [
            'slug' => 'kilo',
            'name_fa' => 'کیلو (Kilo)',
            'driver' => 'openai',
            'base_url' => 'https://ai-gateway.kilo.ai/api/v1',
            'site_url' => 'https://app.kilo.ai/',
            'sort_order' => 8,
            'models' => [
                ['code' => 'openai/gpt-4.1-mini', 'name' => 'GPT-4.1 mini (Kilo)', 'name_fa' => 'جی‌پی‌تی ۴.۱ مینی', 'context' => 128000, 'json' => 1, 'cats' => ['auto' => 9, 'json' => 6]],
                ['code' => 'anthropic/claude-sonnet-4.5', 'name' => 'Claude Sonnet 4.5 (Kilo)', 'name_fa' => 'کلود سانِت ۴.۵', 'context' => 200000, 'json' => 1, 'cats' => ['smart' => 8]],
            ],
        ],
        [
            'slug' => 'meganova',
            'name_fa' => 'مگانووا (MegaNova)',
            'driver' => 'openai',
            'base_url' => 'https://api.meganova.ai/v1',
            'site_url' => 'https://console.meganova.ai/apiKeys',
            'sort_order' => 9,
            'models' => [
                ['code' => 'meta-llama/Llama-3.3-70B-Instruct', 'name' => 'Llama 3.3 70B (MegaNova)', 'name_fa' => 'لاما ۳.۳ ۷۰B مگانووا', 'context' => 131072, 'json' => 1, 'is_active' => 0, 'notes' => 'اعتبار حساب MegaNova کافی نیست؛ پس از شارژ، مدل را فعال کنید.', 'cats' => ['auto' => 9, 'persian' => 8]],
                ['code' => 'Qwen/Qwen2.5-72B-Instruct', 'name' => 'Qwen2.5 72B (MegaNova)', 'name_fa' => 'کیوون ۲.۵ ۷۲B', 'context' => 131072, 'json' => 1, 'is_active' => 0, 'notes' => 'اعتبار حساب MegaNova کافی نیست.', 'cats' => ['auto' => 10, 'persian' => 9]],
            ],
        ],
        [
            'slug' => 'gonkabroker',
            'name_fa' => 'گونکا بروکر (GonkaBroker)',
            'driver' => 'openai',
            'base_url' => 'https://api.gonkabroker.com/v1',
            'site_url' => 'https://app.gonkabroker.com/api-keys',
            'sort_order' => 10,
            'models' => [
                ['code' => 'llama-3.3-70b-instruct', 'name' => 'Llama 3.3 70B (Gonka)', 'name_fa' => 'لاما ۳.۳ ۷۰B گونکا', 'context' => 131072, 'json' => 1, 'cats' => ['auto' => 10]],
                ['code' => 'gpt-4o-mini', 'name' => 'GPT-4o mini (Gonka)', 'name_fa' => 'جی‌پی‌تی ۴o مینی گونکا', 'context' => 128000, 'json' => 1, 'cats' => ['auto' => 11, 'json' => 7]],
            ],
        ],
        [
            'slug' => 'parsibit-demo',
            'name_fa' => 'سرویس‌دهنده دمو (آزمایشی)',
            'driver' => 'mock',
            'base_url' => '',
            'site_url' => '',
            'sort_order' => 99,
            'is_active' => 0,
            'models' => [
                ['code' => 'parsibit-demo-chat', 'name' => 'Parsibit Demo Chat', 'name_fa' => 'چت دمو پارسی بیت', 'context' => 8192, 'json' => 1, 'cats' => ['auto' => 98, 'fast' => 98, 'persian' => 98, 'json' => 98, 'smart' => 98]],
            ],
        ],
    ],

    /**
     * شناسه‌های قدیمی که سرویس‌دهنده‌ها بازنشسته کرده‌اند. هنگام به‌روزرسانی کاتالوگ
     * از پنل، این مدل‌ها به‌صورت خودکار غیرفعال می‌شوند تا درخواست‌ها به مدل‌های سالم بروند.
     */
    'retired_models' => [
        'gemini-2.5-flash',
        'gemini-2.5-pro',
        'gemini-2.0-flash',
        'llama-3.3-70b-versatile',
        'llama-3.1-8b-instant',
        'qwen/qwen3-32b',
        'Meta-Llama-3.3-70B-Instruct',
        'DeepSeek-R1-Distill-Llama-70B',
        'Qwen2.5-Coder-32B-Instruct',
        '@cf/meta/llama-3.1-8b-instruct',
        'google/gemini-2.5-flash',
        'anthropic/claude-3.7-sonnet',
        'anthropic/claude-sonnet-4',
    ],

    'categories' => [
        ['slug' => 'parsibit-auto', 'name_fa' => 'هوشمند (پیش‌فرض)', 'description' => 'انتخاب متعادل از نظر سرعت، دقت و سهمیه برای مکالمات روزمره', 'sort_order' => 1],
        ['slug' => 'parsibit-fast', 'name_fa' => 'فوق‌سریع', 'description' => 'مدل‌های سبک و بسیار سریع برای چت لحظه‌ای و پاسخ کوتاه', 'sort_order' => 2],
        ['slug' => 'parsibit-persian', 'name_fa' => 'تخصصی فارسی', 'description' => 'مدل‌هایی با درک و نگارش روان زبان فارسی', 'sort_order' => 3],
        ['slug' => 'parsibit-json', 'name_fa' => 'خروجی ساختاریافته (JSON)', 'description' => 'فقط مدل‌هایی که خروجی معتبر JSON تولید می‌کنند', 'sort_order' => 4],
        ['slug' => 'parsibit-smart', 'name_fa' => 'استدلال و کدنویسی', 'description' => 'مدل‌های قدرتمند برای تحلیل پیچیده، برنامه‌نویسی و منطق', 'sort_order' => 5],
    ],

    // نگاشت کلید کوتاه دسته در فایل مدل‌ها به slug واقعی
    'category_keys' => [
        'auto' => 'parsibit-auto',
        'fast' => 'parsibit-fast',
        'persian' => 'parsibit-persian',
        'json' => 'parsibit-json',
        'smart' => 'parsibit-smart',
    ],
];
