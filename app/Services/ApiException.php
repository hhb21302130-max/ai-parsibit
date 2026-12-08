<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** خطای سطح API با کد وضعیت و نوع خطای استاندارد OpenAI */
final class ApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public int $status = 400,
        public string $errorType = 'invalid_request_error',
        public ?string $errorCode = null,
    ) {
        parent::__construct($message);
    }

    public static function invalid(string $message, ?string $code = null): self
    {
        return new self($message, 400, 'invalid_request_error', $code);
    }

    public static function unauthorized(string $message = 'کلید API نامعتبر است.'): self
    {
        return new self($message, 401, 'authentication_error', 'invalid_api_key');
    }

    public static function quota(string $message): self
    {
        return new self($message, 429, 'insufficient_quota', 'quota_exceeded');
    }

    public static function unavailable(string $message): self
    {
        return new self($message, 503, 'server_error', 'upstream_unavailable');
    }
}
