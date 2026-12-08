<?php

declare(strict_types=1);

namespace App\Services\Gateway;

use App\Http\Response;
use App\Http\StreamedResponse;
use App\Repositories\LogRepository;
use App\Repositories\ProviderKeyRepository;
use App\Services\ApiException;
use App\Services\QuotaService;
use App\Support\Settings;
use App\Support\Str;

/**
 * دروازه (Gateway) اصلی: اعتبارسنجی، مسیریابی، Failover، استریم SSE، سهمیه و لاگ.
 *
 * قراردادها:
 * - ورودی و خروجی استاندارد OpenAI است.
 * - سهمیه قبل از درخواست بررسی و فقط پس از پاسخ موفق کسر می‌شود.
 * - هدرهای SSE تا تأیید پاسخ ۲۰۰ بالادستی ارسال نمی‌شوند (Failover امن).
 */
final class GatewayService
{
    private HttpClientInterface $http;

    /** امکان تزریق کلاینت جایگزین (برای تست) */
    private static ?HttpClientInterface $defaultHttp = null;

    /** گیرندهٔ خروجی استریم (برای تست) */
    private static $outputSink = null;

    public static function useHttpClient(?HttpClientInterface $http): void
    {
        self::$defaultHttp = $http;
    }

    public static function useOutputSink(?callable $sink): void
    {
        self::$outputSink = $sink;
    }

    public function __construct(?HttpClientInterface $http = null)
    {
        $this->http = $http ?? self::$defaultHttp ?? new CurlHttpClient();
    }

    /**
     * @param array<string, mixed> $payload درخواست استاندارد OpenAI
     * @param array<string, mixed> $context user، source، api_key_id، ip، allow_direct
     */
    public function handle(array $payload, array $context): Response
    {
        $user = (array) ($context['user'] ?? []);
        $source = (string) ($context['source'] ?? 'api');

        try {
            $payload = $this->validatePayload($payload);
            QuotaService::ensure($user, $source);
        } catch (ApiException $exception) {
            return $this->errorResponse($exception->getMessage(), $exception->status, $exception->errorType, $exception->errorCode);
        }

        $requested = (string) $payload['model'];
        $allowDirect = (bool) ($context['allow_direct'] ?? false);
        $target = RoutingEngine::resolveTarget($requested, $allowDirect);

        if ($target === null) {
            $hint = $allowDirect
                ? 'نام مدل یا دسته درخواستی در سیستم موجود و فعال نیست.'
                : 'برای استفاده از نام مدل واقعی، دسترسی مستقیم باید توسط مدیر فعال شود. از شناسه دسته‌ها استفاده کنید.';
            return $this->errorResponse('مدل «' . $requested . '» یافت نشد. ' . $hint, 404, 'invalid_request_error', 'model_not_found');
        }

        $wantsJson = ($payload['response_format']['type'] ?? '') === 'json_object';
        $isJsonCategory = $target['type'] === 'category' && str_ends_with((string) $target['category']['slug'], '-json');
        $forceJson = $wantsJson || $isJsonCategory;
        if ($forceJson && !$wantsJson) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $candidates = RoutingEngine::candidatesFor($target, $forceJson, (bool) ($payload['stream'] ?? false));
        if ($candidates === []) {
            return $this->errorResponse(
                'در حال حاضر هیچ مدل سالمی در دسترس نیست' . ($forceJson ? ' که از خروجی JSON پشتیبانی کند' : '') . '. لطفاً چند دقیقه بعد دوباره تلاش کنید.',
                503,
                'server_error',
                'no_candidates'
            );
        }

        $streamEnabled = Settings::bool('stream_enabled', true);
        if ((bool) ($payload['stream'] ?? false) && $streamEnabled) {
            return new StreamedResponse(function () use ($payload, $target, $candidates, $context, $requested): void {
                $this->streamWithFailover($payload, $target, $candidates, $context, $requested);
            });
        }

        return $this->chatWithFailover($payload, $target, $candidates, $context, $requested);
    }

    // ------------------------------------------------------------------
    // اعتبارسنجی ورودی
    // ------------------------------------------------------------------

    /** @throws ApiException */
    private function validatePayload(array $payload): array
    {
        $model = trim((string) ($payload['model'] ?? ''));
        if ($model === '') {
            throw ApiException::invalid('پارامتر model الزامی است.');
        }

        $messages = $payload['messages'] ?? null;
        if (!is_array($messages) || $messages === []) {
            throw ApiException::invalid('پارامتر messages باید آرایه‌ای غیرخالی از پیام‌ها باشد.');
        }

        $clean = [];
        foreach ($messages as $message) {
            if (!is_array($message)) {
                throw ApiException::invalid('ساختار هر پیام باید شیء با role و content باشد.');
            }
            $role = (string) ($message['role'] ?? 'user');
            if (!in_array($role, ['system', 'developer', 'user', 'assistant'], true)) {
                throw ApiException::invalid('نقش پیام نامعتبر است: ' . $role);
            }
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
            if (!is_string($content)) {
                throw ApiException::invalid('مقدار content پیام باید متن باشد.');
            }
            $content = trim($content);
            if ($content === '' && $role !== 'assistant') {
                throw ApiException::invalid('متن پیام نمی‌تواند خالی باشد.');
            }
            $clean[] = ['role' => $role === 'developer' ? 'system' : $role, 'content' => $content];
        }

        $historyLimit = max(2, Settings::int('history_messages_limit', 40));
        if (count($clean) > $historyLimit) {
            $systemMessages = array_values(array_filter($clean, static fn (array $m): bool => $m['role'] === 'system'));
            $others = array_values(array_filter($clean, static fn (array $m): bool => $m['role'] !== 'system'));
            $keep = max(1, $historyLimit - count($systemMessages));
            $clean = array_merge($systemMessages, array_slice($others, -$keep));
        }

        $maxInput = max(500, Settings::int('max_input_chars', 8000));
        $totalChars = 0;
        foreach ($clean as $message) {
            $length = mb_strlen($message['content']);
            if ($length > $maxInput) {
                throw ApiException::invalid(
                    'طول هر پیام حداکثر ' . fa_digits((string) $maxInput) . ' کاراکتر مجاز است.',
                    'input_too_long'
                );
            }
            $totalChars += $length;
        }
        if ($totalChars > $maxInput * 3) {
            throw ApiException::invalid('حجم کل مکالمه بیش از حد مجاز است. تاریخچه را کوتاه‌تر کنید.', 'input_too_long');
        }

        $maxOutput = max(64, Settings::int('max_output_tokens', 2048));
        $requestedMax = isset($payload['max_tokens']) && is_numeric($payload['max_tokens'])
            ? (int) $payload['max_tokens']
            : (isset($payload['max_completion_tokens']) && is_numeric($payload['max_completion_tokens']) ? (int) $payload['max_completion_tokens'] : $maxOutput);

        $normalized = [
            'model' => $model,
            'messages' => $clean,
            'stream' => (bool) ($payload['stream'] ?? false),
            'max_tokens' => max(16, min($requestedMax, $maxOutput)),
            'max_completion_tokens' => null,
        ];

        if (isset($payload['temperature']) && is_numeric($payload['temperature'])) {
            $normalized['temperature'] = max(0.0, min(2.0, (float) $payload['temperature']));
        }
        if (isset($payload['top_p']) && is_numeric($payload['top_p'])) {
            $normalized['top_p'] = max(0.0, min(1.0, (float) $payload['top_p']));
        }
        if (!empty($payload['stop'])) {
            $stop = is_array($payload['stop']) ? array_values(array_filter(array_map('strval', $payload['stop']))) : [(string) $payload['stop']];
            if ($stop !== []) {
                $normalized['stop'] = array_slice($stop, 0, 4);
            }
        }
        if (isset($payload['response_format']) && is_array($payload['response_format'])) {
            $type = (string) ($payload['response_format']['type'] ?? '');
            if (in_array($type, ['json_object', 'json_schema', 'text'], true)) {
                $normalized['response_format'] = $payload['response_format'];
            }
        }
        if (isset($payload['stream_options']['include_usage'])) {
            $normalized['stream_options'] = ['include_usage' => (bool) $payload['stream_options']['include_usage']];
        }
        if (isset($payload['presence_penalty']) && is_numeric($payload['presence_penalty'])) {
            $normalized['presence_penalty'] = (float) $payload['presence_penalty'];
        }
        if (isset($payload['frequency_penalty']) && is_numeric($payload['frequency_penalty'])) {
            $normalized['frequency_penalty'] = (float) $payload['frequency_penalty'];
        }

        return $normalized;
    }

    // ------------------------------------------------------------------
    // حالت غیر استریم
    // ------------------------------------------------------------------

    private function chatWithFailover(array $payload, array $target, array $candidates, array $context, string $requested): Response
    {
        $startedAt = microtime(true);
        $attempts = $this->buildAttempts($candidates, max(1, Settings::int('max_attempts', 4)));
        $prompt = $this->promptText($payload['messages']);
        $deadModels = [];
        $lastError = 'سرویس‌دهنده‌ای برای پاسخ در دسترس نبود.';
        $used = 0;

        foreach ($attempts as $attempt) {
            $model = $attempt['candidate'];
            if (isset($deadModels[(int) $model['id']])) {
                continue;
            }
            $keyRow = $attempt['key'];
            $used++;
            $adapter = AdapterFactory::make((string) $model['driver_type']);
            $provider = AdapterFactory::mergeProviderExtra($model, $keyRow);

            if ($adapter->isLocal()) {
                $result = $adapter->respond($payload);
                return $this->successResponse($payload, $model, $keyRow, $requested, $result, $prompt, $startedAt, $used, $context);
            }

            $apiKey = ProviderKeyRepository::plainKey($keyRow);
            if ($apiKey === null || $apiKey === '') {
                ProviderKeyRepository::markDisabled((int) $keyRow['id'], null, 'کلید قابل رمزگشایی نبود.');
                $lastError = 'کلید API سرویس‌دهنده قابل استفاده نیست (کلید رمزنگاری تغییر کرده است).';
                continue;
            }

            HealthManager::markKeyUsed($keyRow);
            $outcome = $this->executeAttempt($provider, $keyRow, $adapter, $apiKey, $payload, $model);

            if ($outcome['ok']) {
                /** @var AdapterResult $result */
                $result = $outcome['result'];
                return $this->successResponse($payload, $model, $keyRow, $requested, $result, $prompt, $startedAt, $used, $context);
            }

            $lastError = (string) $outcome['error'];
            $classification = $outcome['classification'];
            if (is_array($classification)) {
                HealthManager::apply($classification, $model, $keyRow);
                if ($classification['action'] === 'abort') {
                    $this->logFailure($context, $model, $keyRow, $requested, $prompt, $lastError, $used, $startedAt, $classification['status'], $classification['code']);
                    return $this->errorResponse($lastError, 400, 'invalid_request_error', $classification['code']);
                }
                if (in_array($classification['target'], ['model', 'model_provider'], true)) {
                    $deadModels[(int) $model['id']] = true;
                }
            }
        }

        $this->logFailure($context, $candidates[0] ?? [], [], $requested, $prompt, $lastError, $used, $startedAt, 503, 'upstream_unavailable');
        return $this->errorResponse(
            'هیچ‌یک از سرویس‌دهنده‌ها پاسخ نداد. جزئیات: ' . Str::limit($lastError, 220),
            503,
            'server_error',
            'upstream_unavailable'
        );
    }

    /**
     * یک تلاش غیراستریم روی یک کاندیدا
     *
     * @return array{ok:bool, result:?AdapterResult, error:string, classification:?array, response:?HttpResponse}
     */
    private function executeAttempt(array $provider, array $keyRow, AdapterInterface $adapter, string $apiKey, array $payload, array $model): array
    {
        try {
            $prepared = $adapter->prepare($provider, $keyRow, $apiKey, array_merge($payload, [
                '_model_code' => (string) $model['model_code'],
                'stream' => false,
            ]));
        } catch (ProviderConfigurationException $exception) {
            return ['ok' => false, 'result' => null, 'error' => $exception->getMessage(), 'classification' => null, 'response' => null];
        }

        $response = $this->http->post($prepared->url, $prepared->headers, $prepared->bodyJson(), [
            'connect_timeout' => (int) Settings::get('connect_timeout', '5'),
            'timeout' => (int) Settings::get('nonstream_timeout', '60'),
        ]);

        if ($response->isSuccess()) {
            $decoded = $response->json();
            if ($decoded === null || isset($decoded['error'])) {
                $failed = new HttpResponse($response->status, $response->headers, $response->body, $response->error, $response->errno, $response->durationMs);
                return [
                    'ok' => false,
                    'result' => null,
                    'error' => $failed->errorMessage(),
                    'classification' => ErrorClassifier::classify($failed),
                    'response' => $failed,
                ];
            }

            $result = $adapter->parseResponse($decoded);
            if ($result->isEmpty()) {
                return [
                    'ok' => false,
                    'result' => null,
                    'error' => 'پاسخ خالی از سرویس‌دهنده دریافت شد.',
                    'classification' => [
                        'action' => 'failover',
                        'target' => 'model_provider',
                        'cooldown' => null,
                        'disable' => false,
                        'status' => 502,
                        'message' => 'پاسخ خالی از سرویس‌دهنده',
                        'type' => 'server_error',
                        'code' => 'empty_response',
                    ],
                    'response' => $response,
                ];
            }

            return ['ok' => true, 'result' => $result, 'error' => '', 'classification' => null, 'response' => $response];
        }

        return [
            'ok' => false,
            'result' => null,
            'error' => $response->errorMessage(),
            'classification' => ErrorClassifier::classify($response),
            'response' => $response,
        ];
    }

    // ------------------------------------------------------------------
    // حالت استریم
    // ------------------------------------------------------------------

    private function streamWithFailover(array $payload, array $target, array $candidates, array $context, string $requested): void
    {
        @set_time_limit(0);
        ignore_user_abort(false);

        $startedAt = microtime(true);
        $attempts = $this->buildAttempts($candidates, max(1, Settings::int('max_attempts', 4)));
        $prompt = $this->promptText($payload['messages']);
        $deadModels = [];
        $lastError = 'سرویس‌دهنده‌ای برای پاسخ در دسترس نبود.';
        $used = 0;

        $id = 'chatcmpl-' . Str::randomHex(12);
        $created = time();
        $sentHeaders = false;
        $content = '';
        $promptTokens = 0;
        $completionTokens = 0;
        $finishReason = 'stop';
        $includeUsage = (bool) ($payload['stream_options']['include_usage'] ?? false);

        foreach ($attempts as $attempt) {
            $model = $attempt['candidate'];
            if (isset($deadModels[(int) $model['id']])) {
                continue;
            }
            $keyRow = $attempt['key'];
            $used++;
            $adapter = AdapterFactory::make((string) $model['driver_type']);
            $provider = AdapterFactory::mergeProviderExtra($model, $keyRow);

            if ($adapter->isLocal()) {
                $result = $adapter->respond($payload);
                if (!$sentHeaders) {
                    $this->openStream();
                    $sentHeaders = true;
                    $this->emitChunk($id, $created, $requested, ['role' => 'assistant', 'content' => '']);
                }
                foreach ($this->splitForStream($result->content) as $piece) {
                    $content .= $piece;
                    $this->emitChunk($id, $created, $requested, ['content' => $piece]);
                }
                $promptTokens = $result->promptTokens;
                $completionTokens = $result->completionTokens;
                $finishReason = $result->finishReason;
                $this->completeStream($id, $created, $requested, $finishReason, $includeUsage, $promptTokens, $completionTokens);
                $this->afterStreamSuccess($context, $model, $keyRow, $requested, $prompt, $content, $promptTokens, $completionTokens, $startedAt, $used);
                return;
            }

            $apiKey = ProviderKeyRepository::plainKey($keyRow);
            if ($apiKey === null || $apiKey === '') {
                ProviderKeyRepository::markDisabled((int) $keyRow['id'], null, 'کلید قابل رمزگشایی نبود.');
                $lastError = 'کلید API سرویس‌دهنده قابل استفاده نیست.';
                continue;
            }

            try {
                $prepared = $adapter->prepare($provider, $keyRow, $apiKey, array_merge($payload, [
                    '_model_code' => (string) $model['model_code'],
                    'stream' => true,
                ]));
            } catch (ProviderConfigurationException $exception) {
                $lastError = $exception->getMessage();
                continue;
            }

            HealthManager::markKeyUsed($keyRow);

            $buffer = '';
            $sawJsonResponse = false;
            $ttfb = 0;

            $httpResponse = $this->http->stream(
                $prepared->url,
                $prepared->headers,
                $prepared->bodyJson(),
                [
                    'connect_timeout' => (int) Settings::get('connect_timeout', '5'),
                    'ttfb_timeout' => (int) Settings::get('ttfb_timeout', '15'),
                    'stall_timeout' => (int) Settings::get('stall_timeout', '20'),
                    'total_timeout' => 300,
                ],
                function (int $status, array $headers) use (&$sentHeaders, &$sawJsonResponse, $id, $created, $requested): bool {
                    if ($status !== 200) {
                        return false;
                    }
                    $contentType = '';
                    foreach ($headers as $name => $value) {
                        if (strtolower((string) $name) === 'content-type') {
                            $contentType = strtolower((string) $value);
                        }
                    }
                    if (str_contains($contentType, 'application/json')) {
                        // سرویس‌دهنده استریم نداد؛ به حالت غیراستریم برمی‌گردیم.
                        $sawJsonResponse = true;
                        return false;
                    }
                    if (!$sentHeaders) {
                        $this->openStream();
                        $sentHeaders = true;
                        $this->emitChunk($id, $created, $requested, ['role' => 'assistant', 'content' => '']);
                    }
                    return true;
                },
                function (string $data) use (
                    &$buffer,
                    &$content,
                    &$promptTokens,
                    &$completionTokens,
                    &$finishReason,
                    $adapter,
                    $id,
                    $created,
                    $requested
                ): bool {
                    $buffer .= str_replace("\r\n", "\n", $data);
                    while (($position = strpos($buffer, "\n\n")) !== false) {
                        $block = substr($buffer, 0, $position);
                        $buffer = substr($buffer, $position + 2);
                        foreach ($this->parseSseBlock($block) as $dataLine) {
                            if ($dataLine === '[DONE]') {
                                continue;
                            }
                            $decoded = json_decode($dataLine, true);
                            if (!is_array($decoded)) {
                                continue;
                            }
                            foreach ($adapter->parseStreamEvent($decoded) as $event) {
                                if ($event['type'] === 'delta') {
                                    $text = (string) ($event['content'] ?? '');
                                    if ($text === '') {
                                        continue;
                                    }
                                    $content .= $text;
                                    $this->emitChunk($id, $created, $requested, ['content' => $text]);
                                } elseif ($event['type'] === 'usage') {
                                    $promptTokens = max($promptTokens, (int) ($event['prompt_tokens'] ?? 0));
                                    $completionTokens = max($completionTokens, (int) ($event['completion_tokens'] ?? 0));
                                } elseif ($event['type'] === 'finish') {
                                    $finishReason = (string) ($event['reason'] ?? $finishReason);
                                }
                            }
                        }
                    }
                    return true;
                }
            );
            $ttfb = $httpResponse->ttfbMs;

            if ($sawJsonResponse && !$sentHeaders) {
                // تلاش مجدد همان کاندیدا در حالت غیراستریم
                $outcome = $this->executeAttempt($provider, $keyRow, $adapter, $apiKey, $payload, $model);
                if ($outcome['ok'] && $outcome['result'] instanceof AdapterResult) {
                    $result = $outcome['result'];
                    $this->openStream();
                    $sentHeaders = true;
                    $this->emitChunk($id, $created, $requested, ['role' => 'assistant', 'content' => '']);
                    foreach ($this->splitForStream($result->content) as $piece) {
                        $content .= $piece;
                        $this->emitChunk($id, $created, $requested, ['content' => $piece]);
                    }
                    $this->completeStream($id, $created, $requested, $result->finishReason, $includeUsage, $result->promptTokens, $result->completionTokens);
                    $this->afterStreamSuccess($context, $model, $keyRow, $requested, $prompt, $content, $result->promptTokens, $result->completionTokens, $startedAt, $used);
                    return;
                }
                $lastError = (string) ($outcome['error'] ?? $lastError);
                if (is_array($outcome['classification'])) {
                    HealthManager::apply($outcome['classification'], $model, $keyRow);
                    if (in_array($outcome['classification']['target'], ['model', 'model_provider'], true)) {
                        $deadModels[(int) $model['id']] = true;
                    }
                }
                continue;
            }

            if ($sentHeaders) {
                if ($httpResponse->error !== null && $httpResponse->abortReason !== 'client_stopped') {
                    $message = $httpResponse->errorMessage() !== '' ? $httpResponse->errorMessage() : 'قطع ارتباط با سرویس‌دهنده در میانه پاسخ.';
                    $this->emitStreamError($message);
                    $this->logFailure($context, $model, $keyRow, $requested, $prompt, $message, $used, $startedAt, 502, 'stream_interrupted');
                    return;
                }

                if ($promptTokens === 0 && $completionTokens === 0) {
                    $promptTokens = max(1, (int) ceil(mb_strlen($prompt) / 4));
                    $completionTokens = max(1, (int) ceil(mb_strlen($content) / 4));
                }
                $this->completeStream($id, $created, $requested, $finishReason, $includeUsage, $promptTokens, $completionTokens);
                $this->afterStreamSuccess($context, $model, $keyRow, $requested, $prompt, $content, $promptTokens, $completionTokens, $startedAt, $used);
                return;
            }

            // هیچ داده‌ای به کلاینت نرفته است: طبق طبقه‌بندی خطا عمل می‌کنیم.
            $classification = ErrorClassifier::classify($httpResponse);
            $lastError = $classification['message'];
            HealthManager::apply($classification, $model, $keyRow);
            if ($classification['action'] === 'abort') {
                $this->logFailure($context, $model, $keyRow, $requested, $prompt, $lastError, $used, $startedAt, 400, $classification['code']);
                $this->sendJsonError($lastError, 400, 'invalid_request_error', $classification['code']);
                return;
            }
            if (in_array($classification['target'], ['model', 'model_provider'], true)) {
                $deadModels[(int) $model['id']] = true;
            }
        }

        $this->logFailure($context, $candidates[0] ?? [], [], $requested, $prompt, $lastError, $used, $startedAt, 503, 'upstream_unavailable');
        $this->sendJsonError(
            'هیچ‌یک از سرویس‌دهنده‌ها پاسخ نداد. جزئیات: ' . Str::limit($lastError, 220),
            503,
            'server_error',
            'upstream_unavailable'
        );
    }

    // ------------------------------------------------------------------
    // کمکی‌ها
    // ------------------------------------------------------------------

    /**
     * ساخت لیست تلاش‌ها: حداکثر ۲ کلید از هر سرویس‌دهنده، به ترتیب اولویت دسته
     *
     * @param array<int, array<string, mixed>> $candidates
     * @return array<int, array{candidate:array<string,mixed>, key:array<string,mixed>}>
     */
    private function buildAttempts(array $candidates, int $maxAttempts): array
    {
        $attempts = [];
        foreach ($candidates as $candidate) {
            $keys = RoutingEngine::keysForProvider((int) $candidate['provider_id']);
            $taken = 0;
            foreach ($keys as $key) {
                if ($taken >= 2) {
                    break;
                }
                $attempts[] = ['candidate' => $candidate, 'key' => $key];
                $taken++;
                if (count($attempts) >= $maxAttempts) {
                    return $attempts;
                }
            }
        }
        return $attempts;
    }

    private function promptText(array $messages): string
    {
        $lines = [];
        foreach ($messages as $message) {
            $lines[] = '[' . $message['role'] . '] ' . $message['content'];
        }
        return mb_substr(implode("\n", $lines), 0, 20000);
    }

    /** @param list<string> $messages */
    private function successResponse(
        array $payload,
        array $model,
        array $keyRow,
        string $requested,
        AdapterResult $result,
        string $prompt,
        float $startedAt,
        int $attempts,
        array $context
    ): Response {
        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
        $promptTokens = $result->promptTokens > 0 ? $result->promptTokens : max(1, (int) ceil(mb_strlen($prompt) / 4));
        $completionTokens = $result->completionTokens > 0 ? $result->completionTokens : max(1, (int) ceil(mb_strlen($result->content) / 4));

        HealthManager::success($model, $keyRow);
        $this->persistSuccess($context, $model, $keyRow, $requested, $prompt, $result->content, $promptTokens, $completionTokens, $durationMs, $attempts);

        return Response::json([
            'id' => 'chatcmpl-' . Str::randomHex(12),
            'object' => 'chat.completion',
            'created' => time(),
            'model' => $requested,
            'choices' => [[
                'index' => 0,
                'message' => ['role' => 'assistant', 'content' => $result->content],
                'finish_reason' => $result->finishReason !== '' ? $result->finishReason : 'stop',
            ]],
            'usage' => [
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'total_tokens' => $promptTokens + $completionTokens,
            ],
            'provider' => [
                'name' => (string) ($model['provider_name'] ?? ''),
                'slug' => (string) ($model['provider_slug'] ?? ''),
                'model' => (string) $model['model_code'],
                'attempts' => $attempts,
                'latency_ms' => $durationMs,
            ],
        ]);
    }

    private function persistSuccess(
        array $context,
        array $model,
        array $keyRow,
        string $requested,
        string $prompt,
        string $responseText,
        int $promptTokens,
        int $completionTokens,
        int $durationMs,
        int $attempts
    ): void {
        $user = (array) ($context['user'] ?? []);
        LogRepository::create([
            'user_id' => $user['id'] ?? null,
            'api_key_id' => $context['api_key_id'] ?? null,
            'provider_id' => $model['provider_id'] ?? null,
            'provider_key_id' => $keyRow['id'] ?? null,
            'model_id' => $model['id'] ?? null,
            'model_code' => (string) ($model['model_code'] ?? ''),
            'virtual_model' => $requested,
            'source' => (string) ($context['source'] ?? 'api'),
            'status' => 'success',
            'prompt' => mb_substr($prompt, 0, 20000),
            'response' => mb_substr($responseText, 0, 20000),
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'total_tokens' => $promptTokens + $completionTokens,
            'attempts' => $attempts,
            'duration_ms' => $durationMs,
            'ip' => (string) ($context['ip'] ?? ''),
        ]);

        if (isset($user['id'])) {
            QuotaService::consume($user, (string) ($context['source'] ?? 'api'));
        }
    }

    private function afterStreamSuccess(
        array $context,
        array $model,
        array $keyRow,
        string $requested,
        string $prompt,
        string $content,
        int $promptTokens,
        int $completionTokens,
        float $startedAt,
        int $attempts
    ): void {
        HealthManager::success($model, $keyRow);
        $this->persistSuccess(
            $context,
            $model,
            $keyRow,
            $requested,
            $prompt,
            $content,
            $promptTokens,
            $completionTokens,
            (int) round((microtime(true) - $startedAt) * 1000),
            $attempts
        );
    }

    private function logFailure(
        array $context,
        array $model,
        array $keyRow,
        string $requested,
        string $prompt,
        string $error,
        int $attempts,
        float $startedAt,
        int $statusCode,
        ?string $errorCode
    ): void {
        $user = (array) ($context['user'] ?? []);
        LogRepository::create([
            'user_id' => $user['id'] ?? null,
            'api_key_id' => $context['api_key_id'] ?? null,
            'provider_id' => $model['provider_id'] ?? null,
            'provider_key_id' => $keyRow['id'] ?? null,
            'model_id' => $model['id'] ?? null,
            'model_code' => (string) ($model['model_code'] ?? ''),
            'virtual_model' => $requested,
            'source' => (string) ($context['source'] ?? 'api'),
            'status' => 'error',
            'prompt' => mb_substr($prompt, 0, 20000),
            'response' => '',
            'attempts' => $attempts,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'error_code' => $errorCode ?? (string) $statusCode,
            'error_message' => $error,
            'ip' => (string) ($context['ip'] ?? ''),
        ]);
    }

    private function errorResponse(string $message, int $status, string $type, ?string $code): Response
    {
        return Response::json([
            'error' => [
                'message' => $message,
                'type' => $type,
                'code' => $code,
                'param' => null,
            ],
        ], $status);
    }

    private function sendJsonError(string $message, int $status, string $type, ?string $code): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
        }
        $body = (string) json_encode([
            'error' => [
                'message' => $message,
                'type' => $type,
                'code' => $code,
                'param' => null,
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (self::$outputSink !== null) {
            (self::$outputSink)($body);
            return;
        }
        echo $body;
    }

    private function openStream(): void
    {
        if (self::$outputSink !== null) {
            return;
        }
        if (PHP_SAPI !== 'cli') {
            if (!headers_sent()) {
                header('Content-Type: text/event-stream; charset=utf-8');
                header('Cache-Control: no-cache, no-transform');
                header('Connection: keep-alive');
                header('X-Accel-Buffering: no');
            }
            @ini_set('zlib.output_compression', '0');
            @ini_set('output_buffering', '0');
            @ini_set('implicit_flush', '1');
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }
            @ob_implicit_flush(true);
        }
    }

    private function emitChunk(string $id, int $created, string $model, array $delta, ?string $finishReason = null): void
    {
        $this->sse([
            'id' => $id,
            'object' => 'chat.completion.chunk',
            'created' => $created,
            'model' => $model,
            'choices' => [[
                'index' => 0,
                'delta' => $delta === [] ? new \stdClass() : $delta,
                'finish_reason' => $finishReason,
            ]],
        ]);
    }

    private function completeStream(string $id, int $created, string $model, string $finishReason, bool $includeUsage, int $promptTokens, int $completionTokens): void
    {
        $this->emitChunk($id, $created, $model, [], $finishReason !== '' ? $finishReason : 'stop');
        if ($includeUsage) {
            $this->sse([
                'id' => $id,
                'object' => 'chat.completion.chunk',
                'created' => $created,
                'model' => $model,
                'choices' => [],
                'usage' => [
                    'prompt_tokens' => $promptTokens,
                    'completion_tokens' => $completionTokens,
                    'total_tokens' => $promptTokens + $completionTokens,
                ],
            ]);
        }
        $this->sseRaw('[DONE]');
    }

    private function emitStreamError(string $message): void
    {
        $this->sse([
            'error' => [
                'message' => $message,
                'type' => 'server_error',
                'code' => 'stream_interrupted',
            ],
        ]);
        $this->sseRaw('[DONE]');
    }

    private function sse(array $data): void
    {
        $this->sseRaw((string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function sseRaw(string $payload): void
    {
        $text = 'data: ' . $payload . "\n\n";
        if (self::$outputSink !== null) {
            (self::$outputSink)($text);
            return;
        }
        echo $text;
        if (PHP_SAPI !== 'cli') {
            @flush();
        }
    }

    /**
     * استخراج خطوط data از یک بلوک SSE
     *
     * @return list<string>
     */
    private function parseSseBlock(string $block): array
    {
        $lines = [];
        foreach (preg_split('/\r?\n/', $block) ?: [] as $line) {
            $line = trim($line);
            if (!str_starts_with($line, 'data:')) {
                continue;
            }
            $lines[] = trim(substr($line, 5));
        }
        return $lines;
    }

    /** @return list<string> */
    private function splitForStream(string $text, int $size = 24): array
    {
        if ($text === '') {
            return [];
        }
        $chunks = [];
        $length = mb_strlen($text);
        $offset = 0;
        while ($offset < $length) {
            $chunks[] = mb_substr($text, $offset, $size);
            $offset += $size;
        }
        return $chunks;
    }
}
