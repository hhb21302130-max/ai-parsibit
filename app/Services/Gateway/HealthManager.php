<?php

declare(strict_types=1);

namespace App\Services\Gateway;

use App\Repositories\ModelRepository;
use App\Repositories\ProviderKeyRepository;
use App\Support\Db;
use App\Support\Settings;

/** اعمال نتیجه هر تلاش روی سلامت کلید، مدل و سرویس‌دهنده */
final class HealthManager
{
    public static function success(array $model, array $keyRow): void
    {
        ProviderKeyRepository::markHealthy((int) $keyRow['id']);
        ModelRepository::markHealthy((int) $model['id']);

        if ((int) ($model['provider_id'] ?? 0) > 0) {
            Db::update('providers', [
                'health_status' => 'healthy',
                'cooldown_until' => null,
                'consecutive_failures' => 0,
                'last_error_code' => null,
                'last_error_message' => null,
                'updated_at' => now_utc(),
            ], '`id` = ?', [(int) $model['provider_id']]);
        }
    }

    public static function markKeyUsed(array $keyRow): void
    {
        ProviderKeyRepository::markUsed((int) $keyRow['id']);
    }

    /** اعمال نتیجهٔ طبقه‌بندی‌شده خطا روی وضعیت کلید/مدل/سرویس‌دهنده */
    public static function apply(array $classification, array $model, array $keyRow): void
    {
        $code = $classification['status'] > 0 ? $classification['status'] : null;
        $message = (string) $classification['message'];
        $cooldown = $classification['cooldown'];

        if ($classification['target'] === 'key') {
            if ($classification['disable']) {
                ProviderKeyRepository::markDisabled((int) $keyRow['id'], $code, $message);
                return;
            }
            ProviderKeyRepository::markCooldown(
                (int) $keyRow['id'],
                (int) ($cooldown ?? 60),
                $code,
                $message
            );
            return;
        }

        if ($classification['target'] === 'model') {
            if ($classification['disable']) {
                ModelRepository::markDisabled((int) $model['id'], $code, $message);
                return;
            }
            self::modelCooldown($model, $message, (int) ($cooldown ?? 0));
            return;
        }

        if ($classification['target'] === 'model_provider') {
            self::modelCooldown($model, $message, (int) ($cooldown ?? 0));
            return;
        }
    }

    /** Cooldown تصاعدی برای مدل و سرویس‌دهنده (بدون Cron؛ بازگشت خودکار در درخواست بعدی) */
    private static function modelCooldown(array $model, string $message, int $explicitSeconds = 0): void
    {
        if ($explicitSeconds > 0) {
            $seconds = $explicitSeconds;
        } else {
            $steps = Settings::intList('cooldown_steps_5xx', [2, 5, 15, 60]);
            $failures = (int) ($model['consecutive_failures'] ?? 0) + 1;
            $index = min(max(0, $failures - 1), max(0, count($steps) - 1));
            $minutes = $steps[$index] ?? 5;
            $seconds = max(60, $minutes * 60);
        }

        ModelRepository::markCooldown((int) $model['id'], $seconds, null, $message);

        $providerId = (int) ($model['provider_id'] ?? 0);
        if ($providerId > 0) {
            $providerFailures = (int) ($model['provider_failures'] ?? 0) + 1;
            Db::update('providers', [
                'health_status' => 'cooldown',
                'cooldown_until' => gmdate('Y-m-d H:i:s', time() + $seconds),
                'consecutive_failures' => $providerFailures,
                'last_error_message' => mb_substr($message, 0, 490),
                'updated_at' => now_utc(),
            ], '`id` = ?', [$providerId]);
        }
    }

    public static function resetProvider(int $providerId): void
    {
        Db::update('providers', [
            'health_status' => 'healthy',
            'cooldown_until' => null,
            'consecutive_failures' => 0,
            'last_error_code' => null,
            'last_error_message' => null,
            'updated_at' => now_utc(),
        ], '`id` = ?', [$providerId]);
    }
}
