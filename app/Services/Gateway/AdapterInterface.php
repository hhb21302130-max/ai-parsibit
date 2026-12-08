<?php

declare(strict_types=1);

namespace App\Services\Gateway;

/**
 * قرارداد مشترک آداپتورهای سرویس‌دهنده.
 * ورودی همیشه درخواست استاندارد OpenAI و خروجی همیشه پاسخ استاندارد OpenAI است.
 */
interface AdapterInterface
{
    public function driver(): string;

    /**
     * @param array<string, mixed> $provider ردیف جدول providers
     * @param array<string, mixed> $keyRow   ردیف جدول provider_keys
     * @param array<string, mixed> $payload  درخواست OpenAI (messages، temperature، ...) + کلید _model_code
     */
    public function prepare(array $provider, array $keyRow, string $apiKey, array $payload): PreparedRequest;

    /** @param array<string, mixed> $decoded */
    public function parseResponse(array $decoded): AdapterResult;

    /**
     * هر پیام SSE بالادستی را به رویدادهای نرمال‌شده تبدیل می‌کند:
     * ['type' => 'delta', 'content' => '...'] | ['type' => 'usage', ...] | ['type' => 'finish', 'reason' => '...']
     *
     * @param array<string, mixed> $decoded
     * @return list<array<string, mixed>>
     */
    public function parseStreamEvent(array $decoded): array;

    public function supportsStream(): bool;

    /** برای تست اتصال: درخواست لیست مدل‌ها (در صورت پشتیبانی) */
    public function prepareModelsList(array $provider, array $keyRow, string $apiKey): ?PreparedRequest;

    /**
     * @param array<string, mixed> $decoded
     * @return list<string>
     */
    public function parseModelsList(array $decoded): array;

    /** آیا پاسخ به‌صورت محلی تولید می‌شود (سرویس‌دهنده دمو)؟ */
    public function isLocal(): bool;
}
