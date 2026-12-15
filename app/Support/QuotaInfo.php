<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;

/**
 * سهمیه تقریبی سرویس‌های رایگان و تخمین تعداد پیام.
 *
 * اعداد سقف‌ها از مستندات عمومی سرویس‌دهنده‌ها گرفته شده‌اند و ممکن است
 * بدون اطلاع تغییر کنند. مصرف محلی از لاگ‌های خود پارسی‌بیت محاسبه می‌شود؛
 * اگر همان کلید جای دیگری هم استفاده شود، این عدد کامل نیست.
 */
final class QuotaInfo
{
    /** فرض تخمین: یک پیام معمولی چت */
    public const AVG_INPUT_TOKENS = 1000;
    public const AVG_OUTPUT_TOKENS = 500;
    public const AVG_TOKENS = 1500;

    /** تاریخ آخرین بررسی منابع */
    public const CHECKED_AT = '۲۴ آذر ۱۴۰۵';

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $definitions = null;

    /**
     * تعریف هر سرویس‌دهنده.
     *
     * limit_kind:
     *   requests        فقط تعداد درخواست
     *   requests_tokens هم درخواست و هم توکن
     *   tokens          فقط توکن
     *   neurons         نورون کلادفلر
     *   none            بدون سهمیه واقعی
     *
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        if (self::$definitions !== null) {
            return self::$definitions;
        }

        $groqRpd = self::groqRpd();
        $groqChanged = self::groqChanged();

        self::$definitions = [
            'google-ai-studio' => [
                'name' => 'گوگل (Google AI Studio)',
                'plan_label' => '۵۰۰ درخواست در روز برای هر مدل',
                'scope' => 'model',
                'limit_kind' => 'requests',
                'limit_requests' => 500,
                'limit_tokens' => null,
                'limit_neurons' => null,
                'period' => 'day',
                'timezone' => 'America/Los_Angeles',
                'reset_label' => 'هر روز، نیمه‌شب به وقت غرب آمریکا (Pacific)',
                'reset_note' => 'یعنی حدود ۱۰:۳۰ تا ۱۱:۳۰ صبح به وقت ایران؛ نه نیمه‌شب ایران.',
                'message_unit' => 'day',
                'message_note' => 'سقف ۵۰۰ درخواست در روز و ۱۵ درخواست در دقیقه است.',
                'request_word' => 'درخواست',
                'read_label' => 'دقیق‌ترین عدد: داشبورد Google AI Studio',
                'read_note' => 'گوگل API ساده‌ای برای خواندن مصرف نمی‌دهد؛ فقط داشبورد یا متن خطای ۴۲۹ عدد را نشان می‌دهد.',
                'read_tone' => 'warn',
                'dashboard' => 'https://aistudio.google.com/',
                'source' => 'https://ai.google.dev/gemini-api/docs/rate-limits',
                'source_label' => 'محدودیت‌های گوگل',
                'shared' => 'سهمیه روزانه هر مدل جداست؛ محدودیت دقیقه‌ای (۱۵ درخواست) بین کل پروژه مشترک است.',
                'notes' => [
                    'گوگل عدد سهمیه را در مستندات ثابت اعلام نمی‌کند و ممکن است تغییر کند.',
                    'سقف ۱۵ درخواست در دقیقه هم برای همین پروژه اعمال می‌شود.',
                ],
            ],
            'groq' => [
                'name' => 'گراک (Groq)',
                'plan_label' => fa_number($groqRpd) . ' درخواست در روز برای هر مدل',
                'scope' => 'model',
                'limit_kind' => 'requests_tokens',
                'limit_requests' => $groqRpd,
                'limit_tokens' => 200000,
                'limit_neurons' => null,
                'period' => 'day',
                'timezone' => 'UTC',
                'reset_label' => 'هر روز، ۰۰:۰۰ به وقت جهانی (UTC)',
                'reset_note' => 'یعنی ۳:۳۰ بامداد به وقت ایران.',
                'message_unit' => 'day',
                'message_note' => 'با پیام حدود ۱٬۵۰۰ توکنی. سقف ۲۰۰ هزار توکن در روز و ۱۰ درخواست در دقیقه هم اعمال می‌شود.',
                'request_word' => 'درخواست',
                'read_label' => 'گراک در هر پاسخ عدد باقی‌مانده را می‌دهد',
                'read_note' => 'هدرهای x-ratelimit-remaining-requests و x-ratelimit-remaining-tokens در پاسخ گراک هستند؛ این صفحه از لاگ‌های پارسی‌بیت تخمین می‌زند.',
                'read_tone' => 'good',
                'dashboard' => 'https://console.groq.com/',
                'source' => 'https://console.groq.com/docs/rate-limits',
                'source_label' => 'محدودیت‌های گراک',
                'shared' => 'سهمیه در سطح سازمان (نه هر کلید) اعمال می‌شود؛ این عدد برای همین مدل است و سقف دقیق هر مدل در داشبورد دیده می‌شود.',
                'notes' => [
                    $groqChanged
                        ? 'از ۱۴ دسامبر ۲۰۲۶ سقف درخواست روزانه ۱۰۰ شد.'
                        : 'از ۱۴ دسامبر ۲۰۲۶ سقف درخواست روزانه به ۱۰۰ کاهش می‌یابد.',
                    'سقف ۲۰۰ هزار توکن در روز باعث می‌شود با پیام‌های بلند، تعداد پیام‌ها کمتر شود.',
                ],
            ],
            'cloudflare' => [
                'name' => 'کلادفلر (Cloudflare Workers AI)',
                'plan_label' => '۱۰٬۰۰۰ نورون در روز',
                'scope' => 'account',
                'limit_kind' => 'neurons',
                'limit_requests' => null,
                'limit_tokens' => null,
                'limit_neurons' => 10000,
                'neuron_rates' => [
                    '@cf/meta/llama-3.3-70b-instruct-fp8-fast' => [26668, 204805],
                    '@cf/meta/llama-4-scout-17b-16e-instruct' => [24545, 77273],
                    '@cf/qwen/qwen3.8-27b' => [40909, 290909],
                    '@cf/qwen/qwen2.5-coder-32b-instruct' => [60000, 90909],
                ],
                'neuron_rates_default' => [40000, 150000],
                'period' => 'day',
                'timezone' => 'UTC',
                'reset_label' => 'هر روز، ۰۰:۰۰ به وقت جهانی (UTC)',
                'reset_note' => 'یعنی ۳:۳۰ بامداد به وقت ایران.',
                'message_unit' => 'day',
                'message_note' => 'اگر فقط همین مدل را استفاده کنی. ۱۰٬۰۰۰ نورون بین همه مدل‌های کلادفلر مشترک است.',
                'request_word' => 'درخواست',
                'read_label' => 'دقیق‌ترین عدد: داشبورد کلادفلر',
                'read_note' => 'کلادفلر مصرف نورون را در داشبورد و GraphQL نشان می‌دهد؛ در پاسخ معمولی عدد مصرف نمی‌فرستد. این صفحه از توکن‌های لاگ تخمین می‌زند.',
                'read_tone' => 'warn',
                'dashboard' => 'https://dash.cloudflare.com/',
                'source' => 'https://developers.cloudflare.com/workers-ai/platform/pricing/',
                'source_label' => 'قیمت و نورون کلادفلر',
                'shared' => '۱۰٬۰۰۰ نورون در روز بین همه مدل‌های کلادفلر مشترک است.',
                'notes' => [
                    'نورون واحد مصرف کلادفلر است؛ مدل‌های مختلف نورون متفاوت مصرف می‌کنند.',
                    'اگر فقط یک مدل را استفاده کنی، عدد پیام همان مدل در جدول دیده می‌شود.',
                ],
            ],
            'cohere' => [
                'name' => 'کوهیر (Cohere)',
                'plan_label' => '۱٬۰۰۰ فراخوانی در ماه',
                'scope' => 'account',
                'limit_kind' => 'requests',
                'limit_requests' => 1000,
                'limit_tokens' => null,
                'limit_neurons' => null,
                'period' => 'month',
                'timezone' => 'UTC',
                'reset_label' => 'اول هر ماه تقویمی (UTC)',
                'reset_note' => 'یعنی ۳:۳۰ بامداد اول ماه به وقت ایران.',
                'message_unit' => 'month',
                'message_note' => 'یعنی به‌طور میانگین حدود ۳۳ پیام در روز. سهمیه بین سه مدل کوهیر مشترک است.',
                'request_word' => 'فراخوانی',
                'read_label' => 'دقیق‌ترین عدد: داشبورد کوهیر',
                'read_note' => 'داشبورد کوهیر مصرف ماه را نشان می‌دهد؛ پاسخ‌ها هدر محدودیت دقیقه‌ای دارند ولی شمارنده ماهانه در API نیست.',
                'read_tone' => 'warn',
                'dashboard' => 'https://dashboard.cohere.com/',
                'source' => 'https://docs.cohere.com/docs/rate-limits',
                'source_label' => 'محدودیت‌های کوهیر',
                'shared' => '۱٬۰۰۰ فراخوانی در ماه بین هر سه مدل کوهیر مشترک است.',
                'notes' => [
                    'این سهمیه برای کلید Trial است و برای استفاده تولیدی در نظر گرفته نشده است.',
                    'سقف ۲۰ درخواست در دقیقه هم دارد.',
                ],
            ],
            'kilo' => [
                'name' => 'کیلو (Kilo)',
                'plan_label' => '۲۰۰ درخواست در ساعت',
                'scope' => 'account',
                'limit_kind' => 'requests',
                'limit_requests' => 200,
                'limit_tokens' => null,
                'limit_neurons' => null,
                'period' => 'hour',
                'timezone' => 'UTC',
                'reset_label' => 'پنجره ۱ ساعته غلتان',
                'reset_note' => 'از هر درخواست، یک ساعت بعد ظرفیتش آزاد می‌شود؛ ساعت ثابتی ندارد.',
                'message_unit' => 'hour',
                'message_note' => 'سقف روزانه‌ای اعلام نشده و محدودیت به IP است.',
                'request_word' => 'درخواست',
                'read_label' => 'شمارنده رسمی ندارد؛ فقط تخمین',
                'read_note' => 'کیلو عدد مصرف را در API یا داشبورد ساده نشان نمی‌دهد؛ محدودیت ۲۰۰ درخواست در ساعت به IP حساب می‌شود.',
                'read_tone' => 'muted',
                'dashboard' => 'https://app.kilo.ai/',
                'source' => 'https://kilo.ai/docs/getting-started/rate-limits-and-costs',
                'source_label' => 'محدودیت‌های کیلو',
                'shared' => '۲۰۰ درخواست در ساعت بین مدل‌های رایگان کیلو و بر اساس IP مشترک است.',
                'notes' => [
                    'سقف روزانه‌ای برای مدل رایگان اعلام نشده است.',
                    'اگر تعداد زیادی درخواست پشت سر هم بفرستی، ممکن است موقتاً ۴۲۹ بگیری.',
                ],
            ],
            'gonkabroker' => [
                'name' => 'گونکا بروکر (GonkaBroker)',
                'plan_label' => 'حداقل ۱ میلیون توکن در ماه',
                'scope' => 'account',
                'limit_kind' => 'tokens',
                'limit_requests' => null,
                'limit_tokens' => 1000000,
                'limit_neurons' => null,
                'period' => 'month',
                'timezone' => 'UTC',
                'reset_label' => 'اول هر ماه تقویمی (UTC)',
                'reset_note' => 'یعنی ۳:۳۰ بامداد اول ماه به وقت ایران. سهمیه استفاده‌نشده می‌سوزد.',
                'message_unit' => 'month',
                'message_note' => 'بر اساس ۱ میلیون توکن در ماه؛ برای مدل‌های ارزان‌تر ممکن است بیشتر شود.',
                'request_word' => 'درخواست',
                'read_label' => 'دقیق‌ترین عدد: داشبورد گونکا',
                'read_note' => 'موجودی و مصرف در داشبورد GonkaBroker دیده می‌شود؛ این صفحه از توکن‌های لاگ تخمین می‌زند.',
                'read_tone' => 'warn',
                'dashboard' => 'https://gonkabroker.com/',
                'source' => 'https://docs.gonkabroker.com/reference/limits-and-quotas/',
                'source_label' => 'سهمیه‌های گونکا',
                'shared' => 'سهمیه ماهانه بین هر سه مدل گونکا مشترک است.',
                'notes' => [
                    'مقدار دقیق اعتبار به مدل انتخابی هم بستگی دارد؛ برای مدل‌های ارزان‌تر ممکن است بیشتر از ۱ میلیون توکن باشد.',
                    'برای دریافت سهمیه رایگان، تأیید شماره موبایل لازم است.',
                ],
            ],
            'parsibit-demo' => [
                'name' => 'دمو پارسی‌بیت',
                'plan_label' => 'بدون سهمیه واقعی',
                'scope' => 'account',
                'limit_kind' => 'none',
                'limit_requests' => null,
                'limit_tokens' => null,
                'limit_neurons' => null,
                'period' => 'none',
                'timezone' => 'UTC',
                'reset_label' => 'ندارد',
                'reset_note' => 'این مدل آزمایشی است و به سرویس بیرونی وصل نیست.',
                'message_unit' => 'none',
                'message_note' => 'بدون سهمیه واقعی؛ فقط برای تست رابط.',
                'request_word' => 'درخواست',
                'read_label' => 'مصرف واقعی ندارد',
                'read_note' => 'دمو فقط برای تست رابط است و سهمیه سرویس‌دهنده ندارد.',
                'read_tone' => 'muted',
                'dashboard' => '',
                'source' => '',
                'source_label' => '',
                'shared' => '',
                'notes' => [
                    'برای تست سریع مناسب است؛ آن را برای کار واقعی انتخاب نکن.',
                ],
            ],
        ];

        return self::$definitions;
    }

    /** @return array<string, mixed> */
    public static function forProvider(string $slug): array
    {
        $defs = self::definitions();
        return $defs[$slug] ?? [
            'name' => $slug !== '' ? $slug : 'سرویس‌دهنده',
            'plan_label' => 'سهمیه‌اش را نمی‌دانیم',
            'scope' => 'account',
            'limit_kind' => 'unknown',
            'limit_requests' => null,
            'limit_tokens' => null,
            'limit_neurons' => null,
            'period' => 'none',
            'timezone' => 'UTC',
            'reset_label' => 'نامشخص',
            'reset_note' => 'برای این سرویس عدد تأییدشده‌ای نداریم.',
            'message_unit' => 'none',
            'message_note' => '',
            'request_word' => 'درخواست',
            'read_label' => 'فقط داشبورد خود سرویس',
            'read_note' => 'این صفحه مصرف محلی را از لاگ‌ها نشان می‌دهد.',
            'read_tone' => 'muted',
            'dashboard' => '',
            'source' => '',
            'source_label' => '',
            'shared' => '',
            'notes' => [],
        ];
    }

    /** شروع پنجره محاسبه مصرف محلی (UTC) */
    public static function periodStart(string $slug): ?string
    {
        $def = self::forProvider($slug);
        $period = (string) ($def['period'] ?? 'none');

        if ($period === 'none') {
            return null;
        }
        if ($period === 'hour') {
            return gmdate('Y-m-d H:i:s', time() - 3600);
        }

        $timezone = new DateTimeZone((string) ($def['timezone'] ?? 'UTC'));
        $now = new DateTimeImmutable('now', $timezone);
        $start = $period === 'month'
            ? $now->modify('first day of this month')->setTime(0, 0, 0)
            : $now->setTime(0, 0, 0);

        return $start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /** نورون مصرف‌شده یک مدل کلادفلر از روی توکن‌های لاگ */
    public static function modelNeurons(string $slug, string $code, int $promptTokens, int $completionTokens): float
    {
        if ($slug !== 'cloudflare' || $promptTokens + $completionTokens <= 0) {
            return 0.0;
        }

        $def = self::forProvider($slug);
        $rates = $def['neuron_rates'][$code] ?? $def['neuron_rates_default'] ?? [40000, 150000];
        $inputRate = (float) ($rates[0] ?? 40000);
        $outputRate = (float) ($rates[1] ?? 150000);

        return ($promptTokens / 1000000) * $inputRate + ($completionTokens / 1000000) * $outputRate;
    }

    /**
     * اطلاعات یک مدل برای مودال «سهمیه».
     *
     * @param array<string, mixed> $model
     * @param array<int|string, mixed> $snapshot
     * @return array<string, mixed>
     */
    public static function forModel(array $model, array $snapshot = []): array
    {
        $slug = (string) ($model['provider_slug'] ?? '');
        $code = (string) ($model['model_code'] ?? '');
        $def = self::forProvider($slug);
        $providerId = (int) ($model['provider_id'] ?? 0);
        $modelId = (int) ($model['id'] ?? 0);

        $providerRaw = is_array($snapshot[$providerId] ?? null) ? $snapshot[$providerId] : [];
        $modelRaw = is_array($providerRaw['models'][$modelId] ?? null) ? $providerRaw['models'][$modelId] : [];
        $providerUsage = self::normalizeUsage($providerRaw);
        $modelUsage = self::normalizeUsage($modelRaw);

        $limits = self::limits($def);
        $capacity = self::capacity($def, $code);
        $remainingUsage = ($def['scope'] ?? 'account') === 'model' ? $modelUsage : $providerUsage;
        $title = trim((string) ($model['display_name_fa'] ?? ''));
        if ($title === '') {
            $title = trim((string) ($model['display_name'] ?? ''));
        }
        if ($title === '') {
            $title = $code;
        }

        return [
            'id' => $modelId,
            'title' => $title,
            'provider' => (string) ($model['provider_name'] ?? $def['name']),
            'code' => $code,
            'plan_label' => (string) $def['plan_label'],
            'plan_note' => (string) ($def['shared'] ?? ''),
            'messages_label' => $capacity['label'],
            'messages_note' => $capacity['note'],
            'reset_label' => (string) $def['reset_label'],
            'reset_note' => (string) $def['reset_note'],
            'usage_lines' => self::usageLines($def, $modelUsage, $providerUsage),
            'remaining_label' => self::remainingLabel($def, $remainingUsage),
            'read_label' => (string) $def['read_label'],
            'read_note' => (string) $def['read_note'],
            'read_tone' => (string) $def['read_tone'],
            'source_url' => (string) ($def['source'] ?? ''),
            'source_label' => (string) ($def['source_label'] ?? ''),
            'dashboard_url' => (string) ($def['dashboard'] ?? ''),
            'checked' => self::CHECKED_AT,
            'notes' => array_values((array) ($def['notes'] ?? [])),
        ];
    }

    /**
     * خلاصه یک سرویس‌دهنده برای کارت صفحه سهمیه.
     *
     * @param array<string, mixed> $provider
     * @param array<int|string, mixed> $snapshot
     * @param array<int, array<string, mixed>> $models
     * @return array<string, mixed>
     */
    public static function providerCard(array $provider, array $snapshot, array $models): array
    {
        $slug = (string) ($provider['slug'] ?? '');
        $def = self::forProvider($slug);
        $providerId = (int) ($provider['id'] ?? 0);
        $raw = is_array($snapshot[$providerId] ?? null) ? $snapshot[$providerId] : [];
        $usage = self::normalizeUsage($raw);
        $limits = self::limits($def);
        $usedLabel = self::usageValue($def, $usage);
        $remainingLabel = self::remainingLabel($def, $usage);
        $percent = self::percent($limits, $usage);

        if (($def['scope'] ?? 'account') === 'model') {
            $maxUsage = null;
            $maxPercent = -1;
            foreach ($models as $model) {
                $modelId = (int) ($model['id'] ?? 0);
                $modelRaw = $raw['models'][$modelId] ?? [];
                $modelUsage = self::normalizeUsage(is_array($modelRaw) ? $modelRaw : []);
                $modelPercent = self::percent($limits, $modelUsage);
                if ($modelPercent > $maxPercent) {
                    $maxPercent = $modelPercent;
                    $maxUsage = $modelUsage;
                }
            }
            if ($maxUsage !== null) {
                $percent = max(0, $maxPercent);
                $usedLabel = 'بیشترین مصرف یک مدل: ' . self::usageValue($def, $maxUsage);
                $remainingLabel = self::remainingLabel($def, $maxUsage);
            }
        }

        return [
            'id' => $providerId,
            'slug' => $slug,
            'name' => (string) ($provider['name_fa'] ?? $def['name']),
            'plan_label' => (string) $def['plan_label'],
            'reset_label' => (string) $def['reset_label'],
            'reset_note' => (string) $def['reset_note'],
            'shared' => (string) ($def['shared'] ?? ''),
            'read_label' => (string) $def['read_label'],
            'read_note' => (string) $def['read_note'],
            'read_tone' => (string) $def['read_tone'],
            'dashboard' => (string) ($def['dashboard'] ?? ''),
            'source' => (string) ($def['source'] ?? ''),
            'source_label' => (string) ($def['source_label'] ?? ''),
            'checked' => self::CHECKED_AT,
            'used_label' => $usedLabel,
            'remaining_label' => $remainingLabel,
            'percent' => $percent,
            'model_count' => count($models),
            'notes' => array_values((array) ($def['notes'] ?? [])),
        ];
    }

    /** @param array<string, mixed> $def */
    private static function capacity(array $def, string $code): array
    {
        $kind = (string) ($def['limit_kind'] ?? 'unknown');
        $unit = (string) ($def['message_unit'] ?? 'none');
        $count = null;

        if ($kind === 'neurons') {
            $rates = $def['neuron_rates'][$code] ?? $def['neuron_rates_default'] ?? [40000, 150000];
            $perMessage = ((float) $rates[0] * self::AVG_INPUT_TOKENS / 1000000)
                + ((float) $rates[1] * self::AVG_OUTPUT_TOKENS / 1000000);
            if ($perMessage > 0) {
                $count = (int) floor(((int) $def['limit_neurons']) / $perMessage);
            }
        } elseif ($kind === 'tokens') {
            $count = (int) floor(((int) $def['limit_tokens']) / self::AVG_TOKENS);
        } elseif ($kind === 'requests_tokens') {
            $byRequests = (int) $def['limit_requests'];
            $byTokens = (int) floor(((int) $def['limit_tokens']) / self::AVG_TOKENS);
            $count = min($byRequests, $byTokens);
        } elseif ($kind === 'requests') {
            $count = (int) $def['limit_requests'];
        }

        if ($unit === 'none' || $count === null) {
            return [
                'count' => null,
                'label' => $kind === 'none' ? 'نامحدود (آزمایشی)' : 'نامشخص',
                'note' => (string) ($def['read_note'] ?? ''),
            ];
        }

        $unitLabel = self::unitLabel($unit);

        return [
            'count' => $count,
            'label' => 'حدود ' . fa_number($count) . ' پیام ' . $unitLabel,
            'note' => (string) ($def['message_note'] ?? ''),
        ];
    }

    /** @param array<string, mixed> $def */
    private static function limits(array $def): array
    {
        return [
            'requests' => $def['limit_requests'] !== null ? (int) $def['limit_requests'] : null,
            'tokens' => $def['limit_tokens'] !== null ? (int) $def['limit_tokens'] : null,
            'neurons' => $def['limit_neurons'] !== null ? (int) $def['limit_neurons'] : null,
        ];
    }

    /** @param array<string, mixed> $def */
    private static function usageValue(array $def, array $usage): string
    {
        $kind = (string) ($def['limit_kind'] ?? 'unknown');
        $parts = [];

        if (in_array($kind, ['requests', 'requests_tokens'], true)) {
            $parts[] = fa_number((int) $usage['requests']) . ' ' . (string) ($def['request_word'] ?? 'درخواست');
        }
        if (in_array($kind, ['tokens', 'requests_tokens'], true)) {
            $parts[] = fa_number((int) $usage['tokens']) . ' توکن';
        }
        if ($kind === 'neurons') {
            $parts[] = fa_number((int) $usage['requests']) . ' درخواست';
            $parts[] = '~' . fa_number((int) round((float) $usage['neurons'])) . ' نورون';
        }

        if ($kind === 'none' || $kind === 'unknown') {
            return '—';
        }

        return $parts === [] ? '۰' : implode(' · ', $parts);
    }

    /** @param array<string, mixed> $def */
    private static function remainingLabel(array $def, array $usage): string
    {
        $parts = [];
        $requests = (int) $usage['requests'];
        $tokens = (int) $usage['tokens'];
        $neurons = (float) $usage['neurons'];

        if ($def['limit_requests'] !== null) {
            $left = max(0, (int) $def['limit_requests'] - $requests);
            $parts[] = '~' . fa_number($left) . ' ' . (string) ($def['request_word'] ?? 'درخواست');
        }
        if ($def['limit_tokens'] !== null) {
            $left = max(0, (int) $def['limit_tokens'] - $tokens);
            $parts[] = '~' . fa_number($left) . ' توکن';
        }
        if ($def['limit_neurons'] !== null) {
            $left = max(0, (int) round(((int) $def['limit_neurons']) - $neurons));
            $parts[] = '~' . fa_number($left) . ' نورون';
        }

        return $parts === [] ? '—' : implode(' · ', $parts);
    }

    /** @param array<string, mixed> $def */
    private static function usageLines(array $def, array $model, array $provider): array
    {
        return [
            [
                'label' => 'مصرف همین مدل از پارسی‌بیت',
                'value' => self::usageValue($def, $model),
            ],
            [
                'label' => 'مصرف کل این سرویس از پارسی‌بیت',
                'value' => self::usageValue($def, $provider),
            ],
        ];
    }

    /** @param array<string, mixed> $limits */
    private static function percent(array $limits, array $usage): int
    {
        $parts = [];
        if ($limits['requests'] !== null && $limits['requests'] > 0) {
            $parts[] = ((int) $usage['requests'] / $limits['requests']) * 100;
        }
        if ($limits['tokens'] !== null && $limits['tokens'] > 0) {
            $parts[] = ((int) $usage['tokens'] / $limits['tokens']) * 100;
        }
        if ($limits['neurons'] !== null && $limits['neurons'] > 0) {
            $parts[] = ((float) $usage['neurons'] / $limits['neurons']) * 100;
        }

        return $parts === [] ? 0 : (int) min(100, max(0, max($parts)));
    }

    /** @return array{requests:int, tokens:int, neurons:float} */
    private static function normalizeUsage(array $usage): array
    {
        $prompt = (int) ($usage['prompt_tokens'] ?? 0);
        $completion = (int) ($usage['completion_tokens'] ?? 0);

        return [
            'requests' => (int) ($usage['requests'] ?? 0),
            'tokens' => (int) ($usage['tokens'] ?? ($prompt + $completion)),
            'neurons' => (float) ($usage['neurons'] ?? 0),
        ];
    }

    private static function unitLabel(string $unit): string
    {
        return match ($unit) {
            'day' => 'در روز',
            'month' => 'در ماه',
            'hour' => 'در ساعت',
            default => '',
        };
    }

    private static function groqChanged(): bool
    {
        $change = strtotime('2026-12-14T00:00:00Z');
        return $change !== false && time() >= $change;
    }

    private static function groqRpd(): int
    {
        return self::groqChanged() ? 100 : 1000;
    }
}
