<?php

declare(strict_types=1);

namespace App\Services\Gateway;

/** درخواست آماده‌شده برای ارسال به سرویس‌دهنده (پس از تبدیل توسط آداپتور) */
final class PreparedRequest
{
    /** @param array<string, string> $headers @param array<string, mixed> $body */
    public function __construct(
        public string $url,
        public array $headers,
        public array $body,
        public bool $stream = false,
    ) {
    }

    public function bodyJson(): string
    {
        return (string) json_encode($this->body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
