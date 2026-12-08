<?php

declare(strict_types=1);

namespace App\Services\Gateway;

/**
 * لایه ارتباط شبکه با سرویس‌دهنده‌ها.
 * پیاده‌سازی واقعی مبتنی بر cURL است و در تست‌ها FakeHttpClient استفاده می‌شود.
 */
interface HttpClientInterface
{
    /**
     * @param array<string, string> $headers
     * @param array<string, mixed> $options connect_timeout, timeout
     */
    public function post(string $url, array $headers, string $body, array $options = []): HttpResponse;

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed> $options
     */
    public function get(string $url, array $headers, array $options = []): HttpResponse;

    /**
     * درخواست استریم با کال‌بک برای هدرها و داده‌ها.
     *
     * @param array<string, string> $headers
     * @param array<string, mixed> $options connect_timeout, ttfb_timeout, stall_timeout, total_timeout
     * @param callable(int, array<string,string>): bool $onHeaders بازگشت false = قطع پیش از ارسال داده
     * @param callable(string): bool $onChunk بازگشت false = پایان استریم
     */
    public function stream(
        string $url,
        array $headers,
        string $body,
        array $options,
        callable $onHeaders,
        callable $onChunk
    ): HttpResponse;
}
