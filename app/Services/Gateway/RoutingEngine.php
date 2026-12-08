<?php

declare(strict_types=1);

namespace App\Services\Gateway;

use App\Repositories\CategoryRepository;
use App\Repositories\ModelRepository;
use App\Repositories\ProviderKeyRepository;
use App\Support\Db;

/**
 * موتور مسیریابی: تبدیل نام مدل درخواستی (مدل مجازی یا واقعی) به لیست کاندیداهای سالم
 * به ترتیب اولویت.
 */
final class RoutingEngine
{
    /**
     * @return array{type:string, category:array<string,mixed>|null, model:array<string,mixed>|null}|null
     */
    public static function resolveTarget(string $name, bool $allowDirect): ?array
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        $category = CategoryRepository::findBySlug($name);
        if ($category !== null && (int) $category['is_active'] === 1) {
            return ['type' => 'category', 'category' => $category, 'model' => null];
        }

        if ($allowDirect) {
            $model = ModelRepository::findByCode($name);
            if ($model !== null) {
                return ['type' => 'model', 'category' => null, 'model' => $model];
            }
        }

        return null;
    }

    /**
     * کاندیداهای قابل استفاده (مدل + سرویس‌دهنده) با رعایت سلامت و اولویت
     *
     * @param array<string, mixed> $target
     * @return array<int, array<string, mixed>>
     */
    public static function candidatesFor(array $target, bool $requireJson = false, bool $requireStream = false): array
    {
        $now = now_utc();
        $params = [];
        $where = [];

        if ($target['type'] === 'category') {
            $category = $target['category'];
            $sql = 'SELECT m.*, p.`id` AS `provider_id`, p.`name_fa` AS `provider_name`,
                           p.`slug` AS `provider_slug`, p.`driver_type`, p.`base_url`, p.`extra_config`,
                           p.`health_status` AS `provider_health`, p.`cooldown_until` AS `provider_cooldown_until`,
                           p.`consecutive_failures` AS `provider_failures`,
                           cm.`priority` AS `category_priority`
                    FROM `category_models` cm
                    JOIN `models` m ON m.`id` = cm.`model_id`
                    JOIN `providers` p ON p.`id` = m.`provider_id`
                    WHERE cm.`category_id` = ?';
            $params[] = (int) $category['id'];
        } else {
            $model = $target['model'];
            $sql = 'SELECT m.*, p.`id` AS `provider_id`, p.`name_fa` AS `provider_name`,
                           p.`slug` AS `provider_slug`, p.`driver_type`, p.`base_url`, p.`extra_config`,
                           p.`health_status` AS `provider_health`, p.`cooldown_until` AS `provider_cooldown_until`,
                           p.`consecutive_failures` AS `provider_failures`,
                           1 AS `category_priority`
                    FROM `models` m
                    JOIN `providers` p ON p.`id` = m.`provider_id`
                    WHERE m.`id` = ?';
            $params[] = (int) $model['id'];
        }

        $where[] = 'm.`is_active` = 1';
        $where[] = 'p.`is_active` = 1';
        $where[] = "(m.`health_status` = 'healthy' OR (m.`health_status` = 'cooldown' AND (m.`cooldown_until` IS NULL OR m.`cooldown_until` <= ?)))";
        $where[] = "(p.`health_status` = 'healthy' OR (p.`health_status` = 'cooldown' AND (p.`cooldown_until` IS NULL OR p.`cooldown_until` <= ?)))";
        $where[] = "EXISTS (SELECT 1 FROM `provider_keys` k WHERE k.`provider_id` = p.`id` AND k.`is_active` = 1
                        AND (k.`health_status` = 'healthy' OR (k.`health_status` = 'cooldown' AND (k.`cooldown_until` IS NULL OR k.`cooldown_until` <= ?))))";

        if ($requireJson) {
            $where[] = 'm.`supports_json` = 1';
        }
        if ($requireStream) {
            $where[] = 'm.`supports_stream` = 1';
        }

        $params[] = $now;
        $params[] = $now;
        $params[] = $now;

        $orderBy = $target['type'] === 'category'
            ? ' ORDER BY cm.`priority` ASC, m.`id` ASC'
            : ' ORDER BY m.`id` ASC';

        $sql .= ' AND ' . implode(' AND ', $where) . $orderBy;

        return Db::all($sql, $params);
    }

    /**
     * لیست کلیدهای قابل استفاده یک سرویس‌دهنده (کم‌استفاده‌ترین اول)
     *
     * @return array<int, array<string, mixed>>
     */
    public static function keysForProvider(int $providerId): array
    {
        return ProviderKeyRepository::candidatesForProvider($providerId, now_utc());
    }
}
