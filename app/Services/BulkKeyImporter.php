<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ProviderKeyRepository;
use App\Repositories\ProviderRepository;
use App\Support\Str;

/**
 * درج گروهی کلیدهای API از پنل مدیریت (بدون نیاز به CLI یا ویرایش فایل).
 * کلیدها همان‌جا با AES-256-GCM رمزنگاری می‌شوند و تکراری‌ها نادیده گرفته می‌شوند.
 */
final class BulkKeyImporter
{
    /**
     * @param array<int|string, mixed> $keys       map: provider_id => api key
     * @param array<int|string, mixed> $accountIds map: provider_id => account_id (اختیاری، برای Cloudflare)
     * @return array{added:int, skipped:int, restored:int, invalid:int, providers:int, details:list<array{provider:string,status:string,message:string}>}
     */
    public static function import(array $keys, array $accountIds = []): array
    {
        $result = ['added' => 0, 'skipped' => 0, 'restored' => 0, 'invalid' => 0, 'providers' => 0, 'details' => []];
        $touched = [];

        foreach ($keys as $rawProviderId => $rawKey) {
            $providerId = (int) $rawProviderId;
            $provider = ProviderRepository::find($providerId);
            if ($provider === null) {
                continue;
            }

            $name = (string) $provider['name_fa'];
            $key = is_string($rawKey) ? trim($rawKey) : '';
            if ($key === '') {
                continue;
            }

            if (mb_strlen($key) < 8) {
                $result['invalid']++;
                $result['details'][] = ['provider' => $name, 'status' => 'invalid', 'message' => 'کلید کوتاه‌تر از حد مجاز است.'];
                continue;
            }

            $duplicate = self::findDuplicate($providerId, $key);
            if ($duplicate !== null) {
                $result['skipped']++;
                $wasDisabled = (int) ($duplicate['is_active'] ?? 1) !== 1
                    || ($duplicate['health_status'] ?? 'healthy') !== ProviderKeyRepository::STATUS_HEALTHY;
                if ($wasDisabled) {
                    // اگر همین کلید قبلاً به‌خاطر خطای موقت غیرفعال شده، دوباره فعالش می‌کنیم.
                    ProviderKeyRepository::update((int) $duplicate['id'], [
                        'is_active' => 1,
                        'health_status' => ProviderKeyRepository::STATUS_HEALTHY,
                        'cooldown_until' => null,
                        'consecutive_failures' => 0,
                        'last_error_code' => null,
                        'last_error_message' => null,
                    ]);
                    $result['restored']++;
                    $result['details'][] = ['provider' => $name, 'status' => 'skipped', 'message' => 'کلید تکراری بود و دوباره فعال شد.'];
                } else {
                    $result['details'][] = ['provider' => $name, 'status' => 'skipped', 'message' => 'این کلید از قبل ثبت شده است.'];
                }
                continue;
            }

            $accountId = trim((string) ($accountIds[$rawProviderId] ?? $accountIds[$providerId] ?? ''));
            $extra = $accountId !== '' ? ['account_id' => $accountId] : [];

            ProviderKeyRepository::store($providerId, $key, 'درج گروهی', $extra);
            $result['added']++;
            $touched[$providerId] = true;

            if ($accountId !== '') {
                self::mergeProviderExtra($provider, ['account_id' => $accountId]);
            }

            $result['details'][] = ['provider' => $name, 'status' => 'added', 'message' => 'کلید با موفقیت درج شد.'];
        }

        $result['providers'] = count($touched);
        return $result;
    }

    /** کلید تکراری (با همین اثر انگشت) برای این سرویس‌دهنده را برمی‌گرداند. */
    private static function findDuplicate(int $providerId, string $key): ?array
    {
        $hint = Str::maskKey($key);
        foreach (ProviderKeyRepository::forProvider($providerId) as $existing) {
            if (hash_equals((string) $existing['key_hint'], $hint)) {
                return $existing;
            }
        }
        return null;
    }

    /**
     * نگه‌داشتن account_id در تنظیمات سرویس‌دهنده (برای آداپتور Cloudflare)
     *
     * @param array<string, mixed> $provider
     * @param array<string, mixed> $extra
     */
    private static function mergeProviderExtra(array $provider, array $extra): void
    {
        $current = [];
        if ((string) ($provider['extra_config'] ?? '') !== '') {
            $decoded = json_decode((string) $provider['extra_config'], true);
            if (is_array($decoded)) {
                $current = $decoded;
            }
        }

        ProviderRepository::update((int) $provider['id'], [
            'extra_config' => (string) json_encode(array_merge($current, $extra), JSON_UNESCAPED_UNICODE),
        ]);
    }
}
