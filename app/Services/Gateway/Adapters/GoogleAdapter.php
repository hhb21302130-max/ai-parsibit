<?php

declare(strict_types=1);

namespace App\Services\Gateway\Adapters;

use App\Services\Gateway\AdapterResult;
use App\Services\Gateway\PreparedRequest;

/** آداپتور API بومی گوگل (generativelanguage.googleapis.com) */
final class GoogleAdapter extends AbstractAdapter
{
    public function driver(): string
    {
        return 'google';
    }

    public function prepare(array $provider, array $keyRow, string $apiKey, array $payload): PreparedRequest
    {
        $stream = (bool) ($payload['stream'] ?? false);
        $modelCode = (string) ($payload['_model_code'] ?? '');
        $base = rtrim((string) ($provider['base_url'] ?: 'https://generativelanguage.googleapis.com/v1beta'), '/');

        $contents = [];
        $system = $this->systemPrompt($payload);
        foreach ($this->normalizedMessages($payload) as $message) {
            if (in_array($message['role'], ['system', 'developer'], true)) {
                continue;
            }
            $contents[] = [
                'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $message['content']]],
            ];
        }

        $generationConfig = [];
        if (isset($payload['temperature']) && is_numeric($payload['temperature'])) {
            $generationConfig['temperature'] = (float) $payload['temperature'];
        }
        if (isset($payload['top_p']) && is_numeric($payload['top_p'])) {
            $generationConfig['topP'] = (float) $payload['top_p'];
        }
        if (isset($payload['max_tokens']) && is_numeric($payload['max_tokens'])) {
            $generationConfig['maxOutputTokens'] = (int) $payload['max_tokens'];
        }
        if (!empty($payload['stop']) && is_array($payload['stop'])) {
            $generationConfig['stopSequences'] = array_values(array_map('strval', $payload['stop']));
        }
        if ($this->wantsJson($payload)) {
            $generationConfig['responseMimeType'] = 'application/json';
        }

        $body = ['contents' => $contents];
        if ($system !== '') {
            $body['systemInstruction'] = ['parts' => [['text' => $system]]];
        }
        if ($generationConfig !== []) {
            $body['generationConfig'] = $generationConfig;
        }

        $url = $base . '/models/' . rawurlencode($modelCode)
            . ($stream ? ':streamGenerateContent?alt=sse' : ':generateContent');

        return new PreparedRequest(
            url: $url,
            headers: [
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
                'Accept' => $stream ? 'text/event-stream' : 'application/json',
            ],
            body: $body,
            stream: $stream,
        );
    }

    public function parseResponse(array $decoded): AdapterResult
    {
        $candidate = $decoded['candidates'][0] ?? [];
        $content = $this->joinParts($candidate['content']['parts'] ?? []);
        $usage = $decoded['usageMetadata'] ?? [];

        return new AdapterResult(
            content: trim($content),
            promptTokens: (int) ($usage['promptTokenCount'] ?? 0),
            completionTokens: (int) ($usage['candidatesTokenCount'] ?? 0),
            finishReason: strtolower((string) ($candidate['finishReason'] ?? 'stop')),
        );
    }

    public function parseStreamEvent(array $decoded): array
    {
        $events = [];
        $candidate = $decoded['candidates'][0] ?? null;
        if (is_array($candidate)) {
            $text = $this->joinParts($candidate['content']['parts'] ?? []);
            if ($text !== '') {
                $events[] = ['type' => 'delta', 'content' => $text];
            }
            if (!empty($candidate['finishReason'])) {
                $events[] = ['type' => 'finish', 'reason' => strtolower((string) $candidate['finishReason'])];
            }
        }
        if (isset($decoded['usageMetadata']) && is_array($decoded['usageMetadata'])) {
            $events[] = [
                'type' => 'usage',
                'prompt_tokens' => (int) ($decoded['usageMetadata']['promptTokenCount'] ?? 0),
                'completion_tokens' => (int) ($decoded['usageMetadata']['candidatesTokenCount'] ?? 0),
            ];
        }
        return $events;
    }

    public function prepareModelsList(array $provider, array $keyRow, string $apiKey): ?PreparedRequest
    {
        $base = rtrim((string) ($provider['base_url'] ?: 'https://generativelanguage.googleapis.com/v1beta'), '/');
        return new PreparedRequest(
            $base . '/models?pageSize=1000',
            ['x-goog-api-key' => $apiKey, 'Accept' => 'application/json'],
            [],
            false
        );
    }

    public function parseModelsList(array $decoded): array
    {
        $models = [];
        foreach ((array) ($decoded['models'] ?? []) as $item) {
            if (is_array($item) && isset($item['name'])) {
                $models[] = preg_replace('#^models/#', '', (string) $item['name']) ?? (string) $item['name'];
            }
        }
        return $models;
    }
}
