<?php

declare(strict_types=1);

namespace App\Http;

/**
 * پاسخ استریم (Server-Sent Events).
 * هدرها توسط خود callback و در لحظه‌ای که پاسخ بالادستی تأیید شد ارسال می‌شوند.
 */
class StreamedResponse extends Response
{
    /** @var callable(): void */
    private $callback;

    /** @param callable(): void $callback */
    public function __construct(callable $callback)
    {
        parent::__construct(200, ['Content-Type' => 'text/event-stream; charset=utf-8'], '');
        $this->callback = $callback;
    }

    public static function sse(callable $callback): self
    {
        return new self($callback);
    }

    public function send(): void
    {
        ($this->callback)();
    }
}
