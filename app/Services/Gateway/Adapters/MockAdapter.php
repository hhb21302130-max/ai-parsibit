<?php

declare(strict_types=1);

namespace App\Services\Gateway\Adapters;

use App\Services\Gateway\AdapterResult;
use App\Services\Gateway\PreparedRequest;

/**
 * سرویس‌دهنده دمو: پاسخ محلی بدون تماس شبکه.
 * برای آزمایش کامل مسیر Gateway (چت، استریم، لاگ و سهمیه) بدون کلید واقعی.
 */
final class MockAdapter extends AbstractAdapter
{
    public function driver(): string
    {
        return 'mock';
    }

    public function prepare(array $provider, array $keyRow, string $apiKey, array $payload): PreparedRequest
    {
        return new PreparedRequest('mock://local', [], ['payload' => $payload], (bool) ($payload['stream'] ?? false));
    }

    public function isLocal(): bool
    {
        return true;
    }

    public function parseResponse(array $decoded): AdapterResult
    {
        return new AdapterResult(content: (string) ($decoded['content'] ?? ''));
    }

    public function parseStreamEvent(array $decoded): array
    {
        return [['type' => 'delta', 'content' => (string) ($decoded['content'] ?? '')]];
    }

    public function prepareModelsList(array $provider, array $keyRow, string $apiKey): ?PreparedRequest
    {
        return null;
    }

    /** ساخت پاسخ دمو بر اساس آخرین پیام کاربر */
    public function respond(array $payload): AdapterResult
    {
        $last = '';
        foreach ($this->normalizedMessages($payload) as $message) {
            if ($message['role'] === 'user') {
                $last = $message['content'];
            }
        }

        $content = "این یک پاسخ آزمایشی از «سرویس‌دهنده دمو پارسی بیت» است. "
            . "پیام شما دریافت شد: «" . mb_substr($last, 0, 120) . "». "
            . "برای استفاده واقعی، یک کلید API از سرویس‌دهنده‌ها ثبت کنید و مدل‌ها را در دسته‌ها فعال نمایید.";

        if ($this->wantsJson($payload)) {
            $content = json_encode(['demo' => true, 'received' => $last, 'message' => 'پاسخ آزمایشی'], JSON_UNESCAPED_UNICODE) ?: '{}';
        }

        $promptChars = 0;
        foreach ($this->normalizedMessages($payload) as $message) {
            $promptChars += mb_strlen($message['content']);
        }

        return new AdapterResult(
            content: $content,
            promptTokens: max(1, (int) ceil($promptChars / 4)),
            completionTokens: max(1, (int) ceil(mb_strlen($content) / 4)),
            finishReason: 'stop',
        );
    }
}
