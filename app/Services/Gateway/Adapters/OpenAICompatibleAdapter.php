<?php

declare(strict_types=1);

namespace App\Services\Gateway\Adapters;

use App\Services\Gateway\AdapterResult;
use App\Services\Gateway\PreparedRequest;

/**
 * آداپتور استاندارد OpenAI:
 * Groq, Mistral, SambaNova, Requesty, Kilo, MegaNova, GonkaBroker و
 * اندپوینت سازگار OpenAI گوگل.
 */
class OpenAICompatibleAdapter extends AbstractAdapter
{
    public function driver(): string
    {
        return 'openai';
    }

    public function prepare(array $provider, array $keyRow, string $apiKey, array $payload): PreparedRequest
    {
        $stream = (bool) ($payload['stream'] ?? false);

        $body = [
            'model' => (string) ($payload['_model_code'] ?? ''),
            'messages' => $this->normalizedMessages($payload),
            'stream' => $stream,
        ];

        foreach ($this->filterParams($payload) as $param => $value) {
            if ($param === 'max_tokens') {
                $body['max_tokens'] = (int) $value;
                continue;
            }
            $body[$param] = $value;
        }

        if ($stream) {
            $body['stream_options'] = ['include_usage' => true];
        }

        return new PreparedRequest(
            url: $this->chatUrl($provider),
            headers: $this->headers($apiKey, $stream),
            body: $body,
            stream: $stream,
        );
    }

    /** @param array<string, mixed> $provider */
    protected function chatUrl(array $provider): string
    {
        return rtrim((string) ($provider['base_url'] ?? ''), '/') . '/chat/completions';
    }

    /** @return array<string, string> */
    protected function headers(string $apiKey, bool $stream): array
    {
        $headers = [
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ];
        $headers['Accept'] = $stream ? 'text/event-stream' : 'application/json';
        return $headers;
    }

    public function parseResponse(array $decoded): AdapterResult
    {
        $choice = $decoded['choices'][0] ?? [];
        $message = $choice['message'] ?? [];
        $content = $this->joinParts($message['content'] ?? '');
        $reasoning = '';
        foreach (['reasoning_content', 'reasoning'] as $field) {
            if (isset($message[$field]) && is_scalar($message[$field])) {
                $reasoning = trim((string) $message[$field]);
                if ($reasoning !== '') {
                    break;
                }
            }
        }
        // مدل‌های استدلالی (مثل gpt-oss در Groq) ممکن است content را خالی و
        // متن را در reasoning برگردانند؛ برای جلوگیری از «پاسخ خالی»، از آن استفاده می‌کنیم.
        if ($content === '' && $reasoning !== '') {
            $content = $reasoning;
        }

        $usage = $decoded['usage'] ?? [];

        return new AdapterResult(
            content: trim($content),
            promptTokens: (int) ($usage['prompt_tokens'] ?? 0),
            completionTokens: (int) ($usage['completion_tokens'] ?? 0),
            finishReason: (string) ($choice['finish_reason'] ?? 'stop'),
            reasoning: $reasoning,
        );
    }

    public function parseStreamEvent(array $decoded): array
    {
        $events = [];
        $choice = $decoded['choices'][0] ?? null;

        if (is_array($choice)) {
            $delta = $choice['delta'] ?? [];
            $text = $this->joinParts($delta['content'] ?? '');
            if ($text === '') {
                foreach (['reasoning_content', 'reasoning'] as $field) {
                    if (isset($delta[$field]) && is_scalar($delta[$field]) && trim((string) $delta[$field]) !== '') {
                        $text = (string) $delta[$field];
                        break;
                    }
                }
            }
            if ($text !== '') {
                $events[] = ['type' => 'delta', 'content' => $text];
            }
            if (!empty($choice['finish_reason'])) {
                $events[] = ['type' => 'finish', 'reason' => (string) $choice['finish_reason']];
            }
        }

        if (isset($decoded['usage']) && is_array($decoded['usage'])) {
            $events[] = [
                'type' => 'usage',
                'prompt_tokens' => (int) ($decoded['usage']['prompt_tokens'] ?? 0),
                'completion_tokens' => (int) ($decoded['usage']['completion_tokens'] ?? 0),
            ];
        }

        return $events;
    }

    public function prepareModelsList(array $provider, array $keyRow, string $apiKey): ?PreparedRequest
    {
        $url = rtrim((string) ($provider['base_url'] ?? ''), '/') . '/models';
        return new PreparedRequest($url, ['Authorization' => 'Bearer ' . $apiKey, 'Accept' => 'application/json'], [], false);
    }

    public function parseModelsList(array $decoded): array
    {
        $models = [];
        foreach ((array) ($decoded['data'] ?? []) as $item) {
            if (is_array($item) && isset($item['id'])) {
                $models[] = (string) $item['id'];
            }
        }
        return $models;
    }
}
