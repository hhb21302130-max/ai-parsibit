<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Crypto;
use App\Support\Db;

/** چند کلید API برای هر سرویس‌دهنده + وضعیت سلامت مستقل هر کلید */
final class ProviderKeyRepository
{
    public const STATUS_HEALTHY = 'healthy';
    public const STATUS_COOLDOWN = 'cooldown';
    public const STATUS_DISABLED = 'disabled';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forProvider(int $providerId, bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM `provider_keys` WHERE `provider_id` = ?';
        if ($onlyActive) {
            $sql .= ' AND `is_active` = 1';
        }
        $sql .= ' ORDER BY `id` ASC';
        return Db::all($sql, [$providerId]);
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        return Db::first('SELECT * FROM `provider_keys` WHERE `id` = ?', [$id]);
    }

    public static function store(int $providerId, string $apiKey, string $label = '', array $extra = []): int
    {
        $now = now_utc();
        return Db::insert('provider_keys', [
            'provider_id' => $providerId,
            'label' => $label !== '' ? $label : 'کلید اصلی',
            'key_enc' => Crypto::encrypt($apiKey),
            'key_hint' => \App\Support\Str::maskKey($apiKey),
            'extra_config' => $extra === [] ? null : json_encode($extra, JSON_UNESCAPED_UNICODE),
            'is_active' => 1,
            'health_status' => self::STATUS_HEALTHY,
            'consecutive_failures' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public static function update(int $id, array $data): void
    {
        $data['updated_at'] = now_utc();
        Db::update('provider_keys', $data, '`id` = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Db::delete('provider_keys', '`id` = ?', [$id]);
    }

    public static function plainKey(array $keyRow): ?string
    {
        return Crypto::decrypt((string) $keyRow['key_enc']);
    }

    /**
     * کلیدهای کاندید برای یک سرویس‌دهنده، به ترتیب LRU (کم‌استفاده‌ترین اول)
     *
     * @return array<int, array<string, mixed>>
     */
    public static function candidatesForProvider(int $providerId, string $nowUtc): array
    {
        return Db::all(
            "SELECT * FROM `provider_keys`
             WHERE `provider_id` = ? AND `is_active` = 1
               AND (`health_status` = 'healthy'
                    OR (`health_status` = 'cooldown' AND (`cooldown_until` IS NULL OR `cooldown_until` <= ?)))
             ORDER BY (`last_used_at` IS NULL) DESC, `last_used_at` ASC, `id` ASC",
            [$providerId, $nowUtc]
        );
    }

    public static function markHealthy(int $id): void
    {
        self::update($id, [
            'health_status' => self::STATUS_HEALTHY,
            'cooldown_until' => null,
            'consecutive_failures' => 0,
            'last_error_code' => null,
            'last_error_message' => null,
        ]);
    }

    public static function markCooldown(int $id, int $seconds, ?int $errorCode = null, ?string $message = null): void
    {
        $failures = (int) (self::find($id)['consecutive_failures'] ?? 0) + 1;
        self::update($id, [
            'health_status' => self::STATUS_COOLDOWN,
            'cooldown_until' => gmdate('Y-m-d H:i:s', time() + max(5, $seconds)),
            'consecutive_failures' => $failures,
            'last_error_code' => $errorCode,
            'last_error_message' => $message === null ? null : mb_substr($message, 0, 490),
        ]);
    }

    public static function markDisabled(int $id, ?int $errorCode = null, ?string $message = null): void
    {
        self::update($id, [
            'health_status' => self::STATUS_DISABLED,
            'is_active' => 0,
            'last_error_code' => $errorCode,
            'last_error_message' => $message === null ? null : mb_substr($message, 0, 490),
        ]);
    }

    public static function markUsed(int $id): void
    {
        Db::update('provider_keys', ['last_used_at' => now_utc()], '`id` = ?', [$id]);
    }

    /**
     * فعال‌سازی دوباره کلیدهایی که به‌خاطر خطاهای موقت (یا تست‌های قبلی) غیرفعال شده‌اند.
     * فقط از دکمه صریح «به‌روزرسانی کاتالوگ و رفع خطا» فراخوانی می‌شود.
     */
    public static function reviveDisabled(): int
    {
        $rows = Db::all(
            "SELECT `id` FROM `provider_keys` WHERE `is_active` = 0 OR `health_status` = ?",
            [self::STATUS_DISABLED]
        );

        foreach ($rows as $row) {
            self::update((int) $row['id'], [
                'is_active' => 1,
                'health_status' => self::STATUS_HEALTHY,
                'cooldown_until' => null,
                'consecutive_failures' => 0,
                'last_error_code' => null,
                'last_error_message' => null,
            ]);
        }

        return count($rows);
    }

    public static function countAll(): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM `provider_keys` WHERE `is_active` = 1');
    }

    public static function countProblems(): int
    {
        return (int) Db::value(
            "SELECT COUNT(*) FROM `provider_keys` WHERE `health_status` IN ('cooldown', 'disabled')"
        );
    }
}
