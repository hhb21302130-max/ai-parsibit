<?php

declare(strict_types=1);

namespace App\Http;

use App\Support\Config;
use App\Support\Str;
use App\Support\Url;

/** درخواست HTTP مستقل از گلوبال‌ها (قابل استفاده در تست) */
final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, string> $headers
     * @param array<string, string> $cookies
     * @param array<string, mixed> $server
     * @param array<string, string> $routeParams
     */
    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $post = [],
        public array $headers = [],
        public array $cookies = [],
        public array $server = [],
        public string $rawBody = '',
        public array $routeParams = [],
    ) {
        $this->method = strtoupper($this->method);
        $this->path = self::normalizePath($this->path);
    }

    public static function capture(): self
    {
        $server = $_SERVER;
        $method = (string) ($server['REQUEST_METHOD'] ?? 'GET');
        $uri = (string) ($server['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = Url::base();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }

        $headers = [];
        foreach ($server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace('_', '-', substr($key, 5));
                $headers[$name] = (string) $value;
            }
        }
        if (isset($server['CONTENT_TYPE'])) {
            $headers['CONTENT-TYPE'] = (string) $server['CONTENT_TYPE'];
        }
        if (isset($server['CONTENT_LENGTH'])) {
            $headers['CONTENT-LENGTH'] = (string) $server['CONTENT_LENGTH'];
        }
        if (isset($server['PHP_AUTH_USER']) && !isset($headers['AUTHORIZATION'])) {
            $headers['AUTHORIZATION'] = 'Basic ' . base64_encode($server['PHP_AUTH_USER'] . ':' . ($server['PHP_AUTH_PW'] ?? ''));
        }

        $rawBody = (string) file_get_contents('php://input');
        $post = $_POST;
        $contentType = strtolower((string) ($server['CONTENT_TYPE'] ?? ''));
        if ($post === [] && $rawBody !== '' && str_contains($contentType, 'application/json')) {
            $decoded = json_decode($rawBody, true);
            if (is_array($decoded)) {
                $post = $decoded;
            }
        }

        return new self(
            method: $method,
            path: $path,
            query: $_GET,
            post: $post,
            headers: $headers,
            cookies: $_COOKIE,
            server: $server,
            rawBody: $rawBody,
        );
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        if (array_key_exists($key, $this->query)) {
            return $this->query[$key];
        }
        return $default;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->input($key, $default);
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->input($key, $default);
        return is_numeric($value) ? (int) $value : $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->input($key, $default);
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower((string) $value), ['1', 'true', 'on', 'yes'], true);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return array_merge($this->query, $this->post);
    }

    public function header(string $name): ?string
    {
        $name = strtoupper(str_replace('_', '-', $name));
        if (isset($this->headers[$name])) {
            return $this->headers[$name];
        }
        foreach ($this->headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return $value;
            }
        }
        return null;
    }

    public function bearerToken(): ?string
    {
        $authorization = $this->header('Authorization') ?? '';
        if (preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches) === 1) {
            return trim($matches[1]);
        }
        $apiKey = $this->header('X-Api-Key');
        return $apiKey !== null && $apiKey !== '' ? trim($apiKey) : null;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    /** @return array<string, mixed>|null */
    public function json(): ?array
    {
        if (is_array($this->post) && $this->post !== [] && $this->rawBody === '') {
            return $this->post;
        }
        $decoded = json_decode($this->rawBody, true);
        return is_array($decoded) ? $decoded : (is_array($this->post) ? $this->post : null);
    }

    public function wantsJson(): bool
    {
        $accept = strtolower($this->header('Accept') ?? '');
        $requested = strtolower($this->header('X-Requested-With') ?? '');
        return str_contains($accept, 'json')
            || $requested === 'xmlhttprequest'
            || str_starts_with($this->path, '/v1')
            || str_starts_with($this->path, '/api/');
    }

    public function ip(): string
    {
        $forwarded = $this->header('X-Forwarded-For');
        if ($forwarded !== null && $forwarded !== '') {
            $parts = explode(',', $forwarded);
            return trim($parts[0]);
        }
        return (string) ($this->server['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function userAgent(): string
    {
        return Str::limit($this->header('User-Agent') ?? '', 255);
    }

    public function fullUrl(): string
    {
        $query = http_build_query($this->query);
        return Url::to($this->path) . ($query !== '' ? '?' . $query : '');
    }

    public function isSecure(): bool
    {
        return (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off')
            || strtolower($this->header('X-Forwarded-Proto') ?? '') === 'https';
    }

    public static function normalizePath(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?: '/';
        $path = str_replace(['\\', '//'], '/', $path);
        if ($path === '') {
            return '/';
        }
        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }
        return $path === '' ? '/' : $path;
    }
}
