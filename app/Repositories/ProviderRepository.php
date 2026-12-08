<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;

/** سرویس‌دهنده‌ها (سایت‌هایی که کلید API از آن‌ها گرفته‌ایم) */
final class ProviderRepository
{
    /** @return array<int, array<string, mixed>> */
    public static function all(bool $withCounts = true): array
    {
        if (!$withCounts) {
            return Db::all('SELECT * FROM `providers` ORDER BY `sort_order` ASC, `id` ASC');
        }

        return Db::all(
            'SELECT p.*,
                    (SELECT COUNT(*) FROM `provider_keys` k WHERE k.`provider_id` = p.`id` AND k.`is_active` = 1) AS `keys_count`,
                    (SELECT COUNT(*) FROM `models` m WHERE m.`provider_id` = p.`id`) AS `models_count`
             FROM `providers` p
             ORDER BY p.`sort_order` ASC, p.`id` ASC'
        );
    }

    /** @return array<int, array<string, mixed>> */
    public static function active(): array
    {
        return Db::all('SELECT * FROM `providers` WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC');
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        return Db::first('SELECT * FROM `providers` WHERE `id` = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public static function findBySlug(string $slug): ?array
    {
        return Db::first('SELECT * FROM `providers` WHERE `slug` = ?', [$slug]);
    }

    public static function create(array $data): int
    {
        $now = now_utc();
        return Db::insert('providers', [
            'name_fa' => (string) $data['name_fa'],
            'slug' => (string) $data['slug'],
            'driver_type' => (string) $data['driver_type'],
            'base_url' => (string) ($data['base_url'] ?? ''),
            'site_url' => (string) ($data['site_url'] ?? ''),
            'extra_config' => (string) ($data['extra_config'] ?? ''),
            'is_active' => (int) ($data['is_active'] ?? 1),
            'health_status' => 'healthy',
            'sort_order' => (int) ($data['sort_order'] ?? 100),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public static function update(int $id, array $data): void
    {
        $data['updated_at'] = now_utc();
        Db::update('providers', $data, '`id` = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Db::transaction(static function () use ($id): void {
            Db::delete('models', '`provider_id` = ?', [$id]);
            Db::delete('provider_keys', '`provider_id` = ?', [$id]);
            Db::delete('providers', '`id` = ?', [$id]);
        });
    }

    public static function countAll(): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM `providers`');
    }

    public static function countHealthy(): int
    {
        return (int) Db::value("SELECT COUNT(*) FROM `providers` WHERE `health_status` = 'healthy' AND `is_active` = 1");
    }
}
