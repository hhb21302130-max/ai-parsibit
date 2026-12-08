<?php

declare(strict_types=1);

namespace App\Http;

/** پاسخ HTTP ساده */
class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        public int $status = 200,
        public array $headers = [],
        public string $body = '',
    ) {
    }

    public static function html(string $body, int $status = 200, array $headers = []): self
    {
        return new self($status, array_merge([
            'Content-Type' => 'text/html; charset=utf-8',
        ], $headers), $body);
    }

    /** @param array<string, mixed>|string $payload */
    public static function json(array|string $payload, int $status = 200, array $headers = []): self
    {
        $body = is_string($payload)
            ? $payload
            : (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return new self($status, array_merge([
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store',
        ], $headers), $body);
    }

    public static function redirect(string $to, int $status = 302): self
    {
        return new self($status, ['Location' => $to]);
    }

    public static function text(string $body, int $status = 200): self
    {
        return new self($status, ['Content-Type' => 'text/plain; charset=utf-8'], $body);
    }

    public static function noContent(): self
    {
        return new self(204);
    }

    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value, true);
            }
        }
        echo $this->body;
    }
}
