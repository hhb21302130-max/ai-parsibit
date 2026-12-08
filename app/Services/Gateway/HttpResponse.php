<?php

declare(strict_types=1);

namespace App\Services\Gateway;

/** نتیجه یک فراخوانی HTTP به سرویس‌دهنده بالادستی */
final class HttpResponse
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public int $status = 0,
        public array $headers = [],
        public string $body = '',
        public ?string $error = null,
        public int $errno = 0,
        public int $durationMs = 0,
        public ?string $abortReason = null,
        public int $ttfbMs = 0,
    ) {
    }

    public function header(string $name): ?string
    {
        $name = strtolower($name);
        foreach ($this->headers as $key => $value) {
            if (strtolower($key) === $name) {
                return $value;
            }
        }
        return null;
    }

    public function isSuccess(): bool
    {
        return $this->status >= 200 && $this->status < 300 && $this->error === null;
    }

    /** @return array<string, mixed>|null */
    public function json(): ?array
    {
        $decoded = json_decode($this->body, true);
        return is_array($decoded) ? $decoded : null;
    }

    /** پیام خطای خوانا از بدنه پاسخ بالادستی */
    public function errorMessage(): string
    {
        $json = $this->json();
        if (is_array($json)) {
            if (isset($json['error']['message']) && is_string($json['error']['message'])) {
                return $json['error']['message'];
            }
            if (isset($json['message']) && is_string($json['message'])) {
                return $json['message'];
            }
            if (isset($json['error']) && is_string($json['error'])) {
                return $json['error'];
            }
            if (isset($json['detail']) && is_string($json['detail'])) {
                return $json['detail'];
            }
        }
        if ($this->error !== null && $this->error !== '') {
            return $this->error;
        }
        if (trim($this->body) !== '') {
            return mb_substr(trim(strip_tags($this->body)), 0, 300);
        }
        return 'پاسخ نامعتبر از سرویس‌دهنده (HTTP ' . $this->status . ')';
    }
}
