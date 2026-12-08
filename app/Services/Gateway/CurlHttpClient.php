<?php

declare(strict_types=1);

namespace App\Services\Gateway;

/**
 * پیاده‌سازی cURL با تایم‌اوت چندمرحله‌ای:
 * - اتصال کوتاه
 * - تایم‌اوت اولین بایت (TTFB)
 * - تشخیص توقف میان استریم
 * - تایم‌اوت کل
 */
final class CurlHttpClient implements HttpClientInterface
{
    public function post(string $url, array $headers, string $body, array $options = []): HttpResponse
    {
        $startedAt = microtime(true);
        $responseHeaders = [];

        $handle = curl_init($url);
        if ($handle === false) {
            return new HttpResponse(0, [], '', 'curl init failed', 0);
        }

        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $this->headerLines($headers),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => (int) ($options['connect_timeout'] ?? 5),
            CURLOPT_TIMEOUT => (int) ($options['timeout'] ?? 60),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_USERAGENT => 'ParsibitAI/1.0 (+https://ai.parsibit.ir)',
            CURLOPT_HEADERFUNCTION => function ($curl, string $line) use (&$responseHeaders): int {
                $length = strlen($line);
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line) === 1) {
                    $responseHeaders = [];
                    return $length;
                }
                if (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $responseHeaders[trim($name)] = trim($value);
                }
                return $length;
            },
        ]);

        $bodyResult = curl_exec($handle);
        $errno = (int) curl_errno($handle);
        $error = (string) curl_error($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        return new HttpResponse(
            status: $status,
            headers: $responseHeaders,
            body: is_string($bodyResult) ? $bodyResult : '',
            error: $error !== '' ? $error : null,
            errno: $errno,
            durationMs: (int) round((microtime(true) - $startedAt) * 1000),
        );
    }

    public function get(string $url, array $headers, array $options = []): HttpResponse
    {
        $startedAt = microtime(true);
        $responseHeaders = [];

        $handle = curl_init($url);
        if ($handle === false) {
            return new HttpResponse(0, [], '', 'curl init failed', 0);
        }

        curl_setopt_array($handle, [
            CURLOPT_HTTPGET => true,
            CURLOPT_HTTPHEADER => $this->headerLines($headers),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => (int) ($options['connect_timeout'] ?? 5),
            CURLOPT_TIMEOUT => (int) ($options['timeout'] ?? 30),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_USERAGENT => 'ParsibitAI/1.0 (+https://ai.parsibit.ir)',
            CURLOPT_HEADERFUNCTION => function ($curl, string $line) use (&$responseHeaders): int {
                $length = strlen($line);
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line) === 1) {
                    $responseHeaders = [];
                    return $length;
                }
                if (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $responseHeaders[trim($name)] = trim($value);
                }
                return $length;
            },
        ]);

        $bodyResult = curl_exec($handle);
        $errno = (int) curl_errno($handle);
        $error = (string) curl_error($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        return new HttpResponse(
            status: $status,
            headers: $responseHeaders,
            body: is_string($bodyResult) ? $bodyResult : '',
            error: $error !== '' ? $error : null,
            errno: $errno,
            durationMs: (int) round((microtime(true) - $startedAt) * 1000),
        );
    }

    public function stream(
        string $url,
        array $headers,
        string $body,
        array $options,
        callable $onHeaders,
        callable $onChunk
    ): HttpResponse {
        $startedAt = microtime(true);
        $responseHeaders = [];
        $status = 0;
        $headersDelivered = false;
        $firstByteAt = null;
        $lastDataAt = microtime(true);
        $abortReason = null;
        $bytesReceived = 0;

        $ttfb = (float) ($options['ttfb_timeout'] ?? 15);
        $stall = (float) ($options['stall_timeout'] ?? 20);
        $total = (float) ($options['total_timeout'] ?? 300);

        $handle = curl_init($url);
        if ($handle === false) {
            return new HttpResponse(0, [], '', 'curl init failed', 0);
        }

        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $this->headerLines($headers),
            CURLOPT_CONNECTTIMEOUT => (int) ($options['connect_timeout'] ?? 5),
            CURLOPT_TIMEOUT => (int) max(30, $total),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_USERAGENT => 'ParsibitAI/1.0 (+https://ai.parsibit.ir)',
            CURLOPT_NOPROGRESS => false,
            CURLOPT_PROGRESSFUNCTION => function () use (&$firstByteAt, &$lastDataAt, &$abortReason, $startedAt, $ttfb, $stall): int {
                $now = microtime(true);
                if ($firstByteAt === null && ($now - $startedAt) > $ttfb) {
                    $abortReason = 'ttfb_timeout';
                    return 1;
                }
                if ($firstByteAt !== null && ($now - $lastDataAt) > $stall) {
                    $abortReason = 'stall_timeout';
                    return 1;
                }
                return 0;
            },
            CURLOPT_HEADERFUNCTION => function ($curl, string $line) use (
                &$status,
                &$responseHeaders,
                &$headersDelivered,
                &$abortReason,
                $onHeaders
            ): int {
                $length = strlen($line);
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line) === 1) {
                    $status = (int) substr($line, strpos($line, ' ') + 1, 3);
                    $responseHeaders = [];
                    return $length;
                }
                if (trim($line) === '') {
                    if (!$headersDelivered) {
                        $headersDelivered = true;
                        if ($onHeaders($status, $responseHeaders) === false) {
                            $abortReason = 'status_rejected';
                            return 0;
                        }
                    }
                    return $length;
                }
                if (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $responseHeaders[trim($name)] = trim($value);
                }
                return $length;
            },
            CURLOPT_WRITEFUNCTION => function ($curl, string $data) use (
                &$firstByteAt,
                &$lastDataAt,
                &$bytesReceived,
                &$headersDelivered,
                &$abortReason,
                $onChunk
            ): int {
                if (!$headersDelivered) {
                    $abortReason = 'headers_missing';
                    return 0;
                }
                $now = microtime(true);
                $firstByteAt ??= $now;
                $lastDataAt = $now;
                $bytesReceived += strlen($data);

                if ($onChunk($data) === false) {
                    $abortReason = 'client_stopped';
                    return 0;
                }
                return strlen($data);
            },
        ]);

        curl_exec($handle);
        $errno = (int) curl_errno($handle);
        $error = (string) curl_error($handle);
        curl_close($handle);

        // خطای ناشی از قطع عمدی (Write Error) خطای شبکه نیست.
        if ($errno === 23 && $abortReason !== null) {
            $error = '';
            $errno = 0;
        }

        return new HttpResponse(
            status: $status,
            headers: $responseHeaders,
            body: '',
            error: $error !== '' ? $error : null,
            errno: $errno,
            durationMs: (int) round((microtime(true) - $startedAt) * 1000),
            abortReason: $abortReason,
            ttfbMs: $firstByteAt === null ? 0 : (int) round(($firstByteAt - $startedAt) * 1000),
        );
    }

    /**
     * @param array<string, string> $headers
     * @return list<string>
     */
    private function headerLines(array $headers): array
    {
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }
        return $lines;
    }
}
