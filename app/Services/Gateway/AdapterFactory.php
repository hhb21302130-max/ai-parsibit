<?php

declare(strict_types=1);

namespace App\Services\Gateway;

use App\Services\Gateway\Adapters\CloudflareAdapter;
use App\Services\Gateway\Adapters\CohereAdapter;
use App\Services\Gateway\Adapters\GoogleAdapter;
use App\Services\Gateway\Adapters\MockAdapter;
use App\Services\Gateway\Adapters\OpenAICompatibleAdapter;

/** انتخاب آداپتور بر اساس نوع سرویس‌دهنده */
final class AdapterFactory
{
    public static function make(string $driver): AdapterInterface
    {
        return match (strtolower(trim($driver))) {
            'openai', 'openai_compatible', 'openai-compatible' => new OpenAICompatibleAdapter(),
            'google', 'gemini' => new GoogleAdapter(),
            'cohere' => new CohereAdapter(),
            'cloudflare', 'workers-ai' => new CloudflareAdapter(),
            'mock', 'demo' => new MockAdapter(),
            default => new OpenAICompatibleAdapter(),
        };
    }

    /** @return array<string, string> برای نمایش در فرم پنل */
    public static function options(): array
    {
        return [
            'openai' => 'سازگار با OpenAI (Groq، Mistral، SambaNova، Requesty، ...)',
            'google' => 'گوگل (API بومی Gemini)',
            'cohere' => 'کوهیر (Cohere v2)',
            'cloudflare' => 'کلادفلر (Cloudflare Workers AI)',
            'mock' => 'دمو/آزمایشی (بدون تماس شبکه)',
        ];
    }

    /** ادغام تنظیمات اختصاصی کلید (مثل account_id کلادفلر) در تنظیمات سرویس‌دهنده */
    public static function mergeProviderExtra(array $provider, array $keyRow): array
    {
        $providerExtra = json_decode((string) ($provider['extra_config'] ?? ''), true);
        $keyExtra = json_decode((string) ($keyRow['extra_config'] ?? ''), true);

        $merged = [];
        if (is_array($providerExtra)) {
            $merged = $providerExtra;
        }
        if (is_array($keyExtra)) {
            $merged = array_merge($merged, $keyExtra);
        }
        $provider['extra_config'] = json_encode($merged, JSON_UNESCAPED_UNICODE);

        return $provider;
    }
}
