<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ModelRepository;
use App\Repositories\ProviderKeyRepository;
use App\Repositories\ProviderRepository;
use App\Services\Gateway\AdapterFactory;
use App\Services\Gateway\CurlHttpClient;
use App\Services\Gateway\ErrorClassifier;
use App\Services\Gateway\HealthManager;
use App\Services\Gateway\HttpClientInterface;
use App\Services\Gateway\ProviderConfigurationException;
use App\Support\Settings;

/** تست سریع اتصال سرویس‌دهنده و مدل از داخل پنل مدیریت */
final class ProviderTester
{
    /**
     * @return array{ok:bool, message:string, latency_ms:int, models_count:int, details:array<int,array<string,mixed>>}
     */
    public static function testProvider(int $providerId, ?HttpClientInterface $http = null): array
    {
        $http ??= new CurlHttpClient();
        $provider = ProviderRepository::find($providerId);
        if ($provider === null) {
            return self::result(false, 'سرویس‌دهنده یافت نشد.', 0);
        }
        if ((int) $provider['is_active'] !== 1) {
            return self::result(false, 'این سرویس‌دهنده غیرفعال است. ابتدا آن را فعال کنید.', 0);
        }

        $adapter = AdapterFactory::make((string) $provider['driver_type']);
        if ($adapter->isLocal()) {
            return self::result(true, 'سرویس‌دهنده دمو آماده است.', 1);
        }

        $keys = ProviderKeyRepository::forProvider($providerId, true);
        if ($keys === []) {
            return self::result(false, 'هیچ کلید API فعالی برای این سرویس‌دهنده ثبت نشده است.', 0);
        }

        $details = [];
        $anySuccess = false;
        $modelsCount = 0;

        foreach (array_slice($keys, 0, 3) as $keyRow) {
            $adapter = AdapterFactory::make((string) $provider['driver_type']);
            $merged = AdapterFactory::mergeProviderExtra($provider, $keyRow);
            $startedAt = microtime(true);
            $latency = 0;

            $apiKey = ProviderKeyRepository::plainKey($keyRow);
            if ($apiKey === null || $apiKey === '') {
                ProviderKeyRepository::markDisabled((int) $keyRow['id'], null, 'کلید قابل رمزگشایی نبود.');
                $details[] = ['key' => $keyRow['label'], 'ok' => false, 'message' => 'کلید قابل رمزگشایی نیست.', 'latency_ms' => 0];
                continue;
            }

            try {
                $modelsRequest = $adapter->prepareModelsList($merged, $keyRow, $apiKey);
            } catch (ProviderConfigurationException $exception) {
                $details[] = ['key' => $keyRow['label'], 'ok' => false, 'message' => $exception->getMessage(), 'latency_ms' => 0];
                continue;
            }

            if ($modelsRequest !== null) {
                $response = $http->get($modelsRequest->url, $modelsRequest->headers, [
                    'connect_timeout' => (int) Settings::get('connect_timeout', '5'),
                    'timeout' => 20,
                ]);
                $latency = (int) round((microtime(true) - $startedAt) * 1000);

                if ($response->isSuccess()) {
                    $list = $adapter->parseModelsList($response->json() ?? []);
                    if ($list !== []) {
                        $modelsCount = max($modelsCount, count($list));
                        $anySuccess = true;
                        ProviderKeyRepository::markHealthy((int) $keyRow['id']);
                        HealthManager::resetProvider($providerId);
                        $details[] = [
                            'key' => $keyRow['label'],
                            'ok' => true,
                            'message' => 'اتصال برقرار است؛ ' . fa_digits((string) count($list)) . ' مدل در دسترس است.',
                            'latency_ms' => $latency,
                        ];
                        continue;
                    }
                }

                $classification = ErrorClassifier::classify($response);
                if ($response->status === 404 || $response->status === 405) {
                    // برخی سرویس‌دهنده‌ها لیست مدل ندارند؛ به تست چت می‌رویم.
                } else {
                    // تست دستی نباید کلید یا مدل را به‌خاطر خطای موقت غیرفعال کند.
                    $details[] = [
                        'key' => $keyRow['label'],
                        'ok' => false,
                        'message' => $classification['message'],
                        'latency_ms' => $latency,
                    ];
                    continue;
                }
            }

            // تست با یک درخواست چت کوتاه
            $model = self::firstModel($providerId);
            if ($model === null) {
                $details[] = [
                    'key' => $keyRow['label'],
                    'ok' => false,
                    'message' => 'مدلی برای این سرویس‌دهنده ثبت نشده است؛ ابتدا مدل اضافه کنید.',
                    'latency_ms' => 0,
                ];
                continue;
            }

            $payload = [
                'model' => $model['model_code'],
                '_model_code' => $model['model_code'],
                'messages' => [['role' => 'user', 'content' => 'سلام، این یک تست اتصال است. فقط بگو «سالم».']],
                'max_tokens' => 256,
                'stream' => false,
            ];

            $attemptStarted = microtime(true);
            try {
                $prepared = $adapter->prepare($merged, $keyRow, $apiKey, $payload);
            } catch (ProviderConfigurationException $exception) {
                $details[] = ['key' => $keyRow['label'], 'ok' => false, 'message' => $exception->getMessage(), 'latency_ms' => 0];
                continue;
            }

            @set_time_limit(120);
            $response = $http->post($prepared->url, $prepared->headers, $prepared->bodyJson(), [
                'connect_timeout' => (int) Settings::get('connect_timeout', '5'),
                'timeout' => max(60, (int) Settings::get('nonstream_timeout', '60')),
            ]);
            $latency = (int) round((microtime(true) - $attemptStarted) * 1000);

            if ($response->isSuccess() && $response->json() !== null) {
                $result = $adapter->parseResponse($response->json() ?? []);
                if (!$result->isEmpty()) {
                    $anySuccess = true;
                    ProviderKeyRepository::markHealthy((int) $keyRow['id']);
                    ModelRepository::markHealthy((int) $model['id']);
                    HealthManager::resetProvider($providerId);
                    $details[] = [
                        'key' => $keyRow['label'],
                        'ok' => true,
                        'message' => 'اتصال برقرار است. پاسخ: ' . mb_substr($result->content, 0, 80),
                        'latency_ms' => $latency,
                    ];
                    continue;
                }
            }

            $classification = ErrorClassifier::classify($response);
            // در تست اتصال، وضعیت سلامت تغییر نمی‌کند؛ فقط نتیجه گزارش می‌شود.
            $details[] = [
                'key' => $keyRow['label'],
                'ok' => false,
                'message' => $classification['message'],
                'latency_ms' => $latency,
            ];
        }

        $message = $anySuccess
            ? 'اتصال سرویس‌دهنده برقرار است.'
            : 'اتصال برقرار نشد. پیام خطای کلیدها را بررسی کنید.';

        return self::result($anySuccess, $message, 0, $modelsCount, $details);
    }

    /**
     * @return array{ok:bool, message:string, latency_ms:int, content:string, status:int}
     */
    public static function testModel(int $modelId, ?HttpClientInterface $http = null): array
    {
        $http ??= new CurlHttpClient();
        $model = ModelRepository::find($modelId);
        if ($model === null) {
            return ['ok' => false, 'message' => 'مدل یافت نشد.', 'latency_ms' => 0, 'content' => '', 'status' => 0];
        }

        $adapter = AdapterFactory::make((string) $model['driver_type']);
        if ($adapter->isLocal()) {
            $result = $adapter->respond([
                'messages' => [['role' => 'user', 'content' => 'تست مدل دمو']],
                '_model_code' => $model['model_code'],
            ]);
            ModelRepository::markHealthy($modelId);
            return ['ok' => true, 'message' => 'مدل دمو آماده است.', 'latency_ms' => 1, 'content' => $result->content, 'status' => 200];
        }

        $keys = ProviderKeyRepository::forProvider((int) $model['provider_id'], true);
        if ($keys === []) {
            return ['ok' => false, 'message' => 'برای سرویس‌دهنده این مدل، کلید فعالی ثبت نشده است.', 'latency_ms' => 0, 'content' => '', 'status' => 0];
        }

        $keyRow = $keys[0];

        // مدل‌های استدلالی ممکن است دیر پاسخ دهند؛ سقف اجرای تست را بالا می‌بریم.
        @set_time_limit(180);
        $testTimeout = max(90, (int) Settings::get('nonstream_timeout', '60'));
        $startedAt = microtime(true);
        $lastMessage = 'کلید API قابل رمزگشایی نیست.';
        $lastStatus = 0;

        // اگر چند کلید ثبت شده باشد، تست مدل همه را امتحان می‌کند تا یک کلید
        // نامعتبر باعث گزارش اشتباه «مدل خراب» نشود.
        foreach (array_slice($keys, 0, 3) as $keyRow) {
            $apiKey = ProviderKeyRepository::plainKey($keyRow);
            if ($apiKey === null || $apiKey === '') {
                continue;
            }

            $provider = AdapterFactory::mergeProviderExtra($model, $keyRow);
            try {
                $prepared = $adapter->prepare($provider, $keyRow, $apiKey, [
                    'model' => $model['model_code'],
                    '_model_code' => $model['model_code'],
                    'messages' => [['role' => 'user', 'content' => 'سلام! فقط بنویس «سالم».']],
                    'max_tokens' => 256,
                    'stream' => false,
                ]);
            } catch (ProviderConfigurationException $exception) {
                $lastMessage = $exception->getMessage();
                $lastStatus = 0;
                continue;
            }

            $response = $http->post($prepared->url, $prepared->headers, $prepared->bodyJson(), [
                'connect_timeout' => (int) Settings::get('connect_timeout', '5'),
                'timeout' => $testTimeout,
            ]);

            if ($response->isSuccess() && !isset($response->json()['error'])) {
                $result = $adapter->parseResponse($response->json() ?? []);
                if (!$result->isEmpty()) {
                    ModelRepository::markHealthy($modelId);
                    ProviderKeyRepository::markHealthy((int) $keyRow['id']);
                    HealthManager::resetProvider((int) $model['provider_id']);
                    return [
                        'ok' => true,
                        'message' => 'مدل سالم است و پاسخ می‌دهد.',
                        'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                        'content' => $result->content,
                        'status' => 200,
                    ];
                }
            }

            $classification = ErrorClassifier::classify($response);
            $lastMessage = $classification['message'];
            $lastStatus = $response->status;
        }

        // تست سریع مدل نباید مدل یا کلید را غیرفعال/در استراحت ببرد؛
        // این کار فقط هنگام ترافیک واقعی دروازه انجام می‌شود.
        return [
            'ok' => false,
            'message' => $lastMessage,
            'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'content' => '',
            'status' => $lastStatus,
        ];
    }

    /** @return array<string, mixed>|null */
    private static function firstModel(int $providerId): ?array
    {
        $models = ModelRepository::allWithProvider();
        $fallback = null;
        foreach ($models as $model) {
            if ((int) $model['provider_id'] !== $providerId || (int) $model['is_active'] !== 1) {
                continue;
            }
            if (($model['health_status'] ?? 'healthy') === 'healthy') {
                return $model;
            }
            $fallback ??= $model;
        }
        return $fallback;
    }

    /**
     * @param array<int, array<string, mixed>> $details
     * @return array{ok:bool, message:string, latency_ms:int, models_count:int, details:array<int,array<string,mixed>>}
     */
    private static function result(bool $ok, string $message, int $latency, int $modelsCount = 0, array $details = []): array
    {
        return [
            'ok' => $ok,
            'message' => $message,
            'latency_ms' => $latency,
            'models_count' => $modelsCount,
            'details' => $details,
        ];
    }
}
