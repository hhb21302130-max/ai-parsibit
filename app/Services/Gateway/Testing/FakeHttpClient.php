<?php

declare(strict_types=1);

namespace App\Services\Gateway\Testing;

use App\Services\Gateway\HttpClientInterface;
use App\Services\Gateway\HttpResponse;

/**
 * کلاینت HTTP جعلی برای تست مسیرهای Failover و استریم بدون تماس شبکه.
 */
final class FakeHttpClient implements HttpClientInterface
{
    /** @var list<array{method:string, url:string, headers:array<string,string>, body:string}> */
    public array $requests = [];

    /** @var list<callable> */
    private array $queue = [];

    /** @param callable(string, ?callable, ?callable, array<string,string>, string): HttpResponse $responder */
    public function push(callable $responder): self
    {
        $this->queue[] = $responder;
        return $this;
    }

    /** @param array<string, mixed> $payload */
    public function pushJson(array $payload, int $status = 200): self
    {
        $body = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $this->pushJsonRaw($body, $status);
    }

    public function pushJsonRaw(string $body, int $status = 200): self
    {
        return $this->push(static fn (): HttpResponse => new HttpResponse(
            $status,
            ['Content-Type' => 'application/json'],
            $body,
            null,
            0,
            12
        ));
    }

    public function pushNetworkError(string $message = 'Operation timed out', int $errno = 28): self
    {
        return $this->push(static fn (): HttpResponse => new HttpResponse(0, [], '', $message, $errno, 60, 'ttfb_timeout'));
    }

    /**
     * @param list<array<string, mixed>|string> $events
     */
    public function pushStream(array $events, int $status = 200, string $contentType = 'text/event-stream'): self
    {
        return $this->push(static function (string $mode, $onHeaders = null, $onChunk = null) use ($events, $status, $contentType): HttpResponse {
            if ($mode !== 'STREAM') {
                return new HttpResponse(200, ['Content-Type' => 'application/json'], '{"choices":[{"message":{"content":"غیر استریم"}}]}');
            }
            $headers = ['Content-Type' => $contentType];
            if (is_callable($onHeaders) && $onHeaders($status, $headers) === false) {
                return new HttpResponse($status, $headers, '', null, 0, 5, 'status_rejected');
            }
            if (is_callable($onChunk)) {
                $payload = '';
                foreach ($events as $event) {
                    $payload .= 'data: ' . (is_string($event) ? $event : (string) json_encode($event, JSON_UNESCAPED_UNICODE)) . "\n\n";
                }
                $half = (int) ceil(strlen($payload) / 2);
                $onChunk(substr($payload, 0, $half));
                $onChunk(substr($payload, $half));
                $onChunk('data: [DONE]' . "\n\n");
            }
            return new HttpResponse($status, $headers, '', null, 0, 10, null, 4);
        });
    }

    public function post(string $url, array $headers, string $body, array $options = []): HttpResponse
    {
        $this->requests[] = ['method' => 'POST', 'url' => $url, 'headers' => $headers, 'body' => $body];
        $responder = array_shift($this->queue);
        if ($responder === null) {
            return new HttpResponse(200, ['Content-Type' => 'application/json'], '{"choices":[{"message":{"content":"پاسخ پیش‌فرض تست"}}]}');
        }
        return $responder('POST', null, null, $headers, $body);
    }

    public function get(string $url, array $headers, array $options = []): HttpResponse
    {
        $this->requests[] = ['method' => 'GET', 'url' => $url, 'headers' => $headers, 'body' => ''];
        $responder = array_shift($this->queue);
        if ($responder === null) {
            return new HttpResponse(200, ['Content-Type' => 'application/json'], '{"data":[{"id":"test-model"}]}');
        }
        return $responder('GET', null, null, $headers, '');
    }

    public function stream(
        string $url,
        array $headers,
        string $body,
        array $options,
        callable $onHeaders,
        callable $onChunk
    ): HttpResponse {
        $this->requests[] = ['method' => 'STREAM', 'url' => $url, 'headers' => $headers, 'body' => $body];
        $responder = array_shift($this->queue);
        if ($responder === null) {
            return new HttpResponse(0, [], '', 'no response queued', 0);
        }
        return $responder('STREAM', $onHeaders, $onChunk, $headers, $body);
    }

    public function count(): int
    {
        return count($this->requests);
    }
}
