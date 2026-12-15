<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;
use App\Support\Pagination;

/** مدل‌های واقعی سرویس‌دهنده‌ها */
final class ModelRepository
{
    /** @return array<int, array<string, mixed>> */
    public static function allWithProvider(): array
    {
        return Db::all(
            'SELECT m.*, p.`name_fa` AS `provider_name`, p.`slug` AS `provider_slug`,
                    p.`driver_type`, p.`is_active` AS `provider_active`
             FROM `models` m JOIN `providers` p ON p.`id` = m.`provider_id`
             ORDER BY p.`sort_order` ASC, m.`id` ASC'
        );
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        return Db::first(
            'SELECT m.*, p.`name_fa` AS `provider_name`, p.`slug` AS `provider_slug`, p.`driver_type`, p.`base_url`
             FROM `models` m JOIN `providers` p ON p.`id` = m.`provider_id`
             WHERE m.`id` = ?',
            [$id]
        );
    }

    /** @return array<string, mixed>|null */
    public static function findByCode(string $code, ?int $providerId = null): ?array
    {
        if ($providerId !== null) {
            return Db::first(
                'SELECT m.*, p.`name_fa` AS `provider_name`, p.`slug` AS `provider_slug`, p.`driver_type`
                 FROM `models` m JOIN `providers` p ON p.`id` = m.`provider_id`
                 WHERE m.`model_code` = ? AND m.`provider_id` = ?',
                [$code, $providerId]
            );
        }
        return Db::first(
            'SELECT m.*, p.`name_fa` AS `provider_name`, p.`slug` AS `provider_slug`, p.`driver_type`
             FROM `models` m JOIN `providers` p ON p.`id` = m.`provider_id`
             WHERE m.`model_code` = ? AND m.`is_direct` = 1 AND m.`is_active` = 1
             ORDER BY m.`id` ASC',
            [$code]
        );
    }

    public static function create(array $data): int
    {
        $now = now_utc();
        return Db::insert('models', [
            'provider_id' => (int) $data['provider_id'],
            'model_code' => (string) $data['model_code'],
            'display_name' => (string) ($data['display_name'] ?? $data['model_code']),
            'display_name_fa' => (string) ($data['display_name_fa'] ?? ''),
            'supports_json' => (int) ($data['supports_json'] ?? 0),
            'supports_stream' => (int) ($data['supports_stream'] ?? 1),
            'context_window' => (int) ($data['context_window'] ?? 0),
            'max_output_tokens' => (int) ($data['max_output_tokens'] ?? 0),
            'is_active' => (int) ($data['is_active'] ?? 1),
            'is_direct' => (int) ($data['is_direct'] ?? 1),
            'health_status' => 'healthy',
            'notes' => (string) ($data['notes'] ?? ''),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public static function update(int $id, array $data): void
    {
        $data['updated_at'] = now_utc();
        Db::update('models', $data, '`id` = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Db::transaction(static function () use ($id): void {
            Db::delete('category_models', '`model_id` = ?', [$id]);
            Db::delete('models', '`id` = ?', [$id]);
        });
    }

    /**
     * @return array{items:array<int,array<string,mixed>>, total:int, page:int, per_page:int, pages:int, from:int, to:int}
     */
    public static function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['provider_id'])) {
            $where[] = 'm.`provider_id` = ?';
            $params[] = (int) $filters['provider_id'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'EXISTS (SELECT 1 FROM `category_models` cm WHERE cm.`model_id` = m.`id` AND cm.`category_id` = ?)';
            $params[] = (int) $filters['category_id'];
        }
        if (!empty($filters['health'])) {
            $where[] = 'm.`health_status` = ?';
            $params[] = (string) $filters['health'];
        }
        if (!empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $where[] = '(m.`model_code` LIKE ? OR m.`display_name` LIKE ? OR m.`display_name_fa` LIKE ?)';
            array_push($params, $term, $term, $term);
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $total = (int) Db::value('SELECT COUNT(*) FROM `models` m' . $whereSql, $params);
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $items = Db::all(
            'SELECT m.*, p.`name_fa` AS `provider_name`, p.`slug` AS `provider_slug`
             FROM `models` m JOIN `providers` p ON p.`id` = m.`provider_id`' . $whereSql . '
             ORDER BY p.`sort_order` ASC, m.`id` ASC
             LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return Pagination::make($items, $total, $page, $perPage);
    }

    /**
     * دسته‌بندی‌های هر مدل به صورت [model_id => list of categories]
     *
     * @param array<int, int> $modelIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public static function categoriesForModels(array $modelIds): array
    {
        if ($modelIds === []) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($modelIds), '?'));
        $rows = Db::all(
            'SELECT cm.`model_id`, cm.`priority`, c.`id`, c.`slug`, c.`name_fa`
             FROM `category_models` cm JOIN `categories` c ON c.`id` = cm.`category_id`
             WHERE cm.`model_id` IN (' . $placeholders . ')
             ORDER BY c.`sort_order` ASC',
            array_values($modelIds)
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['model_id']][] = $row;
        }
        return $map;
    }

    public static function countAll(): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM `models`');
    }

    public static function countActive(): int
    {
        return (int) Db::value(
            'SELECT COUNT(*) FROM `models` m JOIN `providers` p ON p.`id` = m.`provider_id`
             WHERE m.`is_active` = 1 AND p.`is_active` = 1'
        );
    }

    public static function countHealthy(): int
    {
        return (int) Db::value("SELECT COUNT(*) FROM `models` WHERE `health_status` = 'healthy' AND `is_active` = 1");
    }

    public static function markHealthy(int $id): void
    {
        self::update($id, [
            'health_status' => 'healthy',
            'cooldown_until' => null,
            'consecutive_failures' => 0,
            'last_error_code' => null,
            'last_error_message' => null,
        ]);
    }

    public static function markCooldown(int $id, int $seconds, ?int $errorCode = null, ?string $message = null): void
    {
        $current = self::find($id);
        $failures = (int) ($current['consecutive_failures'] ?? 0) + 1;
        self::update($id, [
            'health_status' => 'cooldown',
            'cooldown_until' => gmdate('Y-m-d H:i:s', time() + max(5, $seconds)),
            'consecutive_failures' => $failures,
            'last_error_code' => $errorCode,
            'last_error_message' => $message === null ? null : mb_substr($message, 0, 490),
        ]);
    }

    public static function markDisabled(int $id, ?int $errorCode = null, ?string $message = null): void
    {
        self::update($id, [
            'health_status' => 'disabled',
            'is_active' => 0,
            'last_error_code' => $errorCode,
            'last_error_message' => $message === null ? null : mb_substr($message, 0, 490),
        ]);
    }
}
