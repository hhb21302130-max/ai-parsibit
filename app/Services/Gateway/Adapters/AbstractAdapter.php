<?php

declare(strict_types=1);

namespace App\Services\Gateway\Adapters;

use App\Services\Gateway\AdapterInterface;
use App\Services\Gateway\AdapterResult;

/** رفتار مشترک آداپتورها: پاک‌سازی پارامترها و اکسترکت پیام‌ها */
abstract class AbstractAdapter implements AdapterInterface
{
    /** پارامترهایی که به‌صورت پیش‌فرض برای سرویس‌دهنده ارسال می‌شوند */
    protected function allowedParams(): array
    {
        return ['temperature', 'top_p', 'max_tokens', 'stop', 'presence_penalty', 'frequency_penalty', 'seed', 'response_format'];
    }

    /** حذف پارامترهای خالی/غیرمجاز و تبدیل نام‌ها به فرمت سرویس‌دهنده */
    protected function filterParams(array $payload): array
    {
        $result = [];
        foreach ($this->allowedParams() as $param) {
            if (!array_key_exists($param, $payload)) {
                continue;
            }
            $value = $payload[$param];
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $result[$param] = $value;
        }
        return $result;
    }

    /** @return list<array{role:string, content:string}> */
    protected function normalizedMessages(array $payload): array
    {
        $messages = [];
        foreach ((array) ($payload['messages'] ?? []) as $message) {
            if (!is_array($message)) {
                continue;
            }
            $role = (string) ($message['role'] ?? 'user');
            $content = $message['content'] ?? '';
            if (is_array($content)) {
                $parts = [];
                foreach ($content as $part) {
                    if (is_array($part) && isset($part['text'])) {
                        $parts[] = (string) $part['text'];
                    } elseif (is_string($part)) {
                        $parts[] = $part;
                    }
                }
                $content = implode("\n", $parts);
            }
            if (!in_array($role, ['system', 'user', 'assistant', 'developer'], true)) {
                $role = 'user';
            }
            $messages[] = ['role' => $role, 'content' => trim((string) $content)];
        }
        return $messages;
    }

    protected function systemPrompt(array $payload): string
    {
        $parts = [];
        foreach ($this->normalizedMessages($payload) as $message) {
            if (in_array($message['role'], ['system', 'developer'], true)) {
                $parts[] = $message['content'];
            }
        }
        return trim(implode("\n\n", $parts));
    }

    protected function wantsJson(array $payload): bool
    {
        return ($payload['response_format']['type'] ?? '') === 'json_object'
            || ($payload['response_format']['type'] ?? '') === 'json_schema';
    }

    protected function numeric(array $payload, string $key, float $default = 0.0): float
    {
        return isset($payload[$key]) && is_numeric($payload[$key]) ? (float) $payload[$key] : $default;
    }

    /** استخراج متن از ساختارهای مختلف parts برای اطمینان از سازگاری */
    protected function joinParts(mixed $parts): string
    {
        if (is_string($parts)) {
            return $parts;
        }
        if (!is_array($parts)) {
            return '';
        }
        $text = [];
        foreach ($parts as $part) {
            if (is_string($part)) {
                $text[] = $part;
            } elseif (is_array($part)) {
                if (isset($part['text']) && is_string($part['text'])) {
                    $text[] = $part['text'];
                } elseif (isset($part['content']) && is_string($part['content'])) {
                    $text[] = $part['content'];
                }
            }
        }
        return implode('', $text);
    }

    public function supportsStream(): bool
    {
        return true;
    }

    public function isLocal(): bool
    {
        return false;
    }

    public function parseModelsList(array $decoded): array
    {
        return [];
    }
}
