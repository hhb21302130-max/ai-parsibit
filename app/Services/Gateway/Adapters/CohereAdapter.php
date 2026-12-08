<?php

declare(strict_types=1);

namespace App\Services\Gateway\Adapters;

use App\Services\Gateway\AdapterResult;
use App\Services\Gateway\PreparedRequest;

/** آداپتور API نسخه ۲ کوهیر (Cohere Chat v2) */
final class CohereAdapter extends AbstractAdapter
{
    public function driver(): string
    {
        return 'cohere';
    }

    protected function allowedParams(): array
    {
        return ['temperature', 'top_p', 'max_tokens', 'stop', 'response_format'];
    }

    public function prepare(array $provider, array $keyRow, string $apiKey, array $payload): PreparedRequest
    {
        $stream = (bool) ($payload['stream'] ?? false);
        $base = rtrim((string) ($provider['base_url'] ?: 'https://api.cohere.com/v2'), '/');

        $body = [
            'model' => (string) ($payload['_model_code'] ?? ''),
            'messages' => $this->normalizedMessages($payload),
            'stream' => $stream,
        ];

        if (isset($payload['temperature']) && is_numeric($payload['temperature'])) {
            $body['temperature'] = (float) $payload['temperature'];
        }
        if (isset($payload['top_p']) && is_numeric($payload['top_p'])) {
            $body['p'] = (float) $payload['top_p'];
        }
        if (isset($payload['max_tokens']) && is_numeric($payload['max_tokens'])) {
            $body['max_tokens'] = (int) $payload['max_tokens'];
        }
        if (!empty($payload['stop']) && is_array($payload['stop'])) {
            $body['stop_sequences'] = array_values(array_map('strval', $payload['stop']));
        }
        if ($this->wantsJson($payload)) {
            $body['response_format'] = ['type' => 'json_object'];
        }

        return new PreparedRequest(
            url: $base . '/chat',
            headers: [
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
                'Accept' => $stream ? 'text/event-stream' : 'application/json',
            ],
            body: $body,
            stream: $stream,
        );
    }

    public function parseResponse(array $decoded): AdapterResult
    {
        $content = $this->joinParts($decoded['message']['content'] ?? []);
        $tokens = $decoded['usage']['tokens'] ?? [];

        return new AdapterResult(
            content: trim($content),
            promptTokens: (int) ($tokens['input_tokens'] ?? 0),
            completionTokens: (int) ($tokens['output_tokens'] ?? 0),
            finishReason: strtolower((string) ($decoded['finish_reason'] ?? 'stop')),
        );
    }

    public function parseStreamEvent(array $decoded): array
    {
        $events = [];
        $type = (string) ($decoded['type'] ?? '');

        if ($type === 'content-delta') {
            $text = $this->joinParts($decoded['delta']['message']['content'] ?? []);
            if ($text !== '') {
                $events[] = ['type' => 'delta', 'content' => $text];
            }
        } elseif ($type === 'message-end') {
            $tokens = $decoded['delta']['usage']['tokens'] ?? [];
            $events[] = [
                'type' => 'usage',
                'prompt_tokens' => (int) ($tokens['input_tokens'] ?? 0),
                'completion_tokens' => (int) ($tokens['output_tokens'] ?? 0),
            ];
            $events[] = [
                'type' => 'finish',
                'reason' => strtolower((string) ($decoded['delta']['finish_reason'] ?? 'stop')),
            ];
        } elseif (isset($decoded['text'])) {
            // قالب قدیمی‌تر استریم کوهیر
            $events[] = ['type' => 'delta', 'content' => (string) $decoded['text']];
        }

        return $events;
    }

    public function prepareModelsList(array $provider, array $keyRow, string $apiKey): ?PreparedRequest
    {
        $base = rtrim((string) ($provider['base_url'] ?: 'https://api.cohere.com/v2'), '/');
        $modelsUrl = str_ends_with($base, '/v2')
            ? substr($base, 0, -3) . '/v1/models'
            : $base . '/models';

        return new PreparedRequest(
            $modelsUrl . '?page_size=100',
            ['Authorization' => 'Bearer ' . $apiKey, 'Accept' => 'application/json'],
            [],
            false
        );
    }

    public function parseModelsList(array $decoded): array
    {
        $models = [];
        foreach ((array) ($decoded['models'] ?? []) as $item) {
            if (is_array($item) && isset($item['name'])) {
                $models[] = (string) $item['name'];
            }
        }
        return $models;
    }
}
