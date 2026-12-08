<?php

declare(strict_types=1);

namespace App\Services\Gateway;

/** نتیجه نرمال‌شده پاسخ مدل (مستقل از سرویس‌دهنده) */
final class AdapterResult
{
    public function __construct(
        public string $content = '',
        public int $promptTokens = 0,
        public int $completionTokens = 0,
        public string $finishReason = 'stop',
        public string $reasoning = '',
    ) {
    }

    public function totalTokens(): int
    {
        return $this->promptTokens + $this->completionTokens;
    }

    public function isEmpty(): bool
    {
        return trim($this->content) === '';
    }
}
