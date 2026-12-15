<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;
use App\Support\Pagination;

/** لاگ کامل درخواست‌ها (چت و API) */
final class LogRepository
{
    public static function create(array $data): int
    {
        return Db::insert('logs', [
            'user_id' => $data['user_id'] ?? null,
            'api_key_id' => $data['api_key_id'] ?? null,
            'provider_id' => $data['provider_id'] ?? null,
            'provider_key_id' => $data['provider_key_id'] ?? null,
            'model_id' => $data['model_id'] ?? null,
            'model_code' => (string) ($data['model_code'] ?? ''),
            'virtual_model' => (string) ($data['virtual_model'] ?? ''),
            'source' => (string) ($data['source'] ?? 'api'),
            'status' => (string) ($data['status'] ?? 'success'),
            'prompt' => (string) ($data['prompt'] ?? ''),
            'response' => (string) ($data['response'] ?? ''),
            'prompt_tokens' => (int) ($data['prompt_tokens'] ?? 0),
            'completion_tokens' => (int) ($data['completion_tokens'] ?? 0),
            'total_tokens' => (int) ($data['total_tokens'] ?? 0),
            'attempts' => (int) ($data['attempts'] ?? 1),
            'duration_ms' => (int) ($data['duration_ms'] ?? 0),
            'error_code' => $data['error_code'] ?? null,
            'error_message' => isset($data['error_message']) ? mb_substr((string) $data['error_message'], 0, 990) : null,
            'ip' => (string) ($data['ip'] ?? ''),
            'created_at' => now_utc(),
        ]);
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        return Db::first(
            'SELECT l.*, u.`mobile`, u.`first_name`, u.`last_name`, p.`name_fa` AS `provider_name`
             FROM `logs` l
             LEFT JOIN `users` u ON u.`id` = l.`user_id`
             LEFT JOIN `providers` p ON p.`id` = l.`provider_id`
             WHERE l.`id` = ?',
            [$id]
        );
    }

    /**
     * @return array{items:array<int,array<string,mixed>>, total:int, page:int, per_page:int, pages:int, from:int, to:int}
     */
    public static function paginate(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['user_id'])) {
            $where[] = 'l.`user_id` = ?';
            $params[] = (int) $filters['user_id'];
        }
        if (!empty($filters['source']) && in_array($filters['source'], ['chat', 'api'], true)) {
            $where[] = 'l.`source` = ?';
            $params[] = $filters['source'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['success', 'error'], true)) {
            $where[] = 'l.`status` = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['provider_id'])) {
            $where[] = 'l.`provider_id` = ?';
            $params[] = (int) $filters['provider_id'];
        }
        if (!empty($filters['model_code'])) {
            $where[] = 'l.`model_code` = ?';
            $params[] = $filters['model_code'];
        }
        if (!empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $where[] = '(l.`prompt` LIKE ? OR l.`response` LIKE ?)';
            array_push($params, $term, $term);
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'l.`created_at` >= ?';
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'l.`created_at` <= ?';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $total = (int) Db::value('SELECT COUNT(*) FROM `logs` l' . $whereSql, $params);
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $items = Db::all(
            'SELECT l.`id`, l.`user_id`, l.`source`, l.`status`, l.`model_code`, l.`virtual_model`,
                    l.`prompt_tokens`, l.`completion_tokens`, l.`duration_ms`, l.`created_at`, l.`error_code`,
                    SUBSTR(l.`prompt`, 1, 160) AS `prompt_excerpt`,
                    SUBSTR(l.`response`, 1, 160) AS `response_excerpt`,
                    u.`mobile`, u.`first_name`, u.`last_name`, p.`name_fa` AS `provider_name`
             FROM `logs` l
             LEFT JOIN `users` u ON u.`id` = l.`user_id`
             LEFT JOIN `providers` p ON p.`id` = l.`provider_id`' . $whereSql . '
             ORDER BY l.`id` DESC
             LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return Pagination::make($items, $total, $page, $perPage);
    }

    public static function countToday(): int
    {
        $tz = new \DateTimeZone((string) config('app.timezone', 'Asia/Tehran'));
        $startUtc = (new \DateTimeImmutable('now', $tz))
            ->setTime(0, 0, 0)
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');

        return (int) Db::value('SELECT COUNT(*) FROM `logs` WHERE `created_at` >= ?', [$startUtc]);
    }

    public static function countSince(string $utc): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM `logs` WHERE `created_at` >= ?', [$utc]);
    }

    public static function errorCountSince(string $utc): int
    {
        return (int) Db::value("SELECT COUNT(*) FROM `logs` WHERE `created_at` >= ? AND `status` = 'error'", [$utc]);
    }

    /** @return array<int, array<string, mixed>> */
    public static function recentForUser(int $userId, int $limit = 5): array
    {
        return Db::all(
            'SELECT `id`, `source`, `status`, `model_code`, `created_at`, `prompt_tokens`, `completion_tokens`
             FROM `logs` WHERE `user_id` = ? ORDER BY `id` DESC LIMIT ' . (int) $limit,
            [$userId]
        );
    }

    /**
     * مصرف روزانه یک کاربر به تفکیک چت/API برای نمودار پیشخوان.
     * مبنای روز، نیمه‌شب منطقه زمانی برنامه است و داده از لاگ واقعی خوانده می‌شود.
     *
     * @return array<int, array{day:string, chat:int, api:int}>
     */
    public static function dailyBySourceForUser(int $userId, int $days = 7): array
    {
        $days = max(1, $days);
        $timezone = new \DateTimeZone((string) config('app.timezone', 'Asia/Tehran'));
        $start = (new \DateTimeImmutable('now', $timezone))
            ->modify('-' . ($days - 1) . ' days')
            ->setTime(0, 0, 0);
        $startUtc = $start->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        $rows = Db::all(
            'SELECT `source`, `created_at` FROM `logs`
             WHERE `user_id` = ? AND `created_at` >= ?',
            [$userId, $startUtc]
        );

        $map = [];
        foreach ($rows as $row) {
            try {
                $created = (new \DateTimeImmutable((string) $row['created_at'], new \DateTimeZone('UTC')))
                    ->setTimezone($timezone);
            } catch (\Exception) {
                continue;
            }
            $day = $created->format('Y-m-d');
            $source = (string) ($row['source'] ?? 'api');
            if (!isset($map[$day])) {
                $map[$day] = ['chat' => 0, 'api' => 0];
            }
            if ($source === 'chat') {
                $map[$day]['chat']++;
            } else {
                $map[$day]['api']++;
            }
        }

        $result = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->modify('+' . $i . ' days')->format('Y-m-d');
            $result[] = [
                'day' => $day,
                'chat' => (int) ($map[$day]['chat'] ?? 0),
                'api' => (int) ($map[$day]['api'] ?? 0),
            ];
        }

        return $result;
    }

    /** @return array<int, array<string, mixed>> */
    public static function dailyCounts(int $days = 7): array
    {
        $since = gmdate('Y-m-d H:i:s', time() - $days * 86400);
        return Db::all(
            "SELECT SUBSTR(`created_at`, 1, 10) AS `day`, COUNT(*) AS `total`,
                    SUM(CASE WHEN `status` = 'success' THEN 1 ELSE 0 END) AS `success`
             FROM `logs` WHERE `created_at` >= ?
             GROUP BY SUBSTR(`created_at`, 1, 10)
             ORDER BY `day` ASC",
            [$since]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public static function topModels(int $days = 7, int $limit = 5): array
    {
        $since = gmdate('Y-m-d H:i:s', time() - $days * 86400);
        return Db::all(
            'SELECT `model_code`, COUNT(*) AS `total` FROM `logs`
             WHERE `created_at` >= ? AND `model_code` <> \'\'
             GROUP BY `model_code` ORDER BY `total` DESC LIMIT ' . (int) $limit,
            [$since]
        );
    }
}
