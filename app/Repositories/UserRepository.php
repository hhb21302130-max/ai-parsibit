<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;
use App\Support\Pagination;
use App\Support\Str;

final class UserRepository
{
    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        return Db::first('SELECT * FROM `users` WHERE `id` = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public static function findByMobile(string $mobile): ?array
    {
        return Db::first('SELECT * FROM `users` WHERE `mobile` = ?', [Str::normalizeMobile($mobile)]);
    }

    /** @return array<string, mixed> */
    public static function create(array $data): array
    {
        $now = now_utc();
        $id = Db::insert('users', [
            'mobile' => Str::normalizeMobile((string) $data['mobile']),
            'first_name' => (string) ($data['first_name'] ?? ''),
            'last_name' => (string) ($data['last_name'] ?? ''),
            'password_hash' => (string) $data['password_hash'],
            'role' => (string) ($data['role'] ?? 'user'),
            'plan' => (string) ($data['plan'] ?? 'free'),
            'is_active' => (int) ($data['is_active'] ?? 1),
            'font_weight' => (int) ($data['font_weight'] ?? 400),
            'chat_daily_limit' => (int) ($data['chat_daily_limit'] ?? 10),
            'api_daily_limit' => (int) ($data['api_daily_limit'] ?? 10),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return self::find($id) ?? [];
    }

    public static function update(int $id, array $data): void
    {
        $data['updated_at'] = now_utc();
        Db::update('users', $data, '`id` = ?', [$id]);
    }

    public static function touchLogin(int $id): void
    {
        Db::update('users', ['last_login_at' => now_utc(), 'updated_at' => now_utc()], '`id` = ?', [$id]);
    }

    /**
     * @return array{items:array<int,array<string,mixed>>, total:int, page:int, per_page:int, pages:int, from:int, to:int}
     */
    public static function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['role']) && in_array($filters['role'], ['admin', 'user'], true)) {
            $where[] = '`role` = ?';
            $params[] = $filters['role'];
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $where[] = '`is_active` = ?';
            $params[] = (int) $filters['is_active'];
        }
        if (!empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $where[] = '(`mobile` LIKE ? OR `first_name` LIKE ? OR `last_name` LIKE ?)';
            array_push($params, $term, $term, $term);
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $total = (int) Db::value('SELECT COUNT(*) FROM `users`' . $whereSql, $params);
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $items = Db::all(
            'SELECT * FROM `users`' . $whereSql . ' ORDER BY `id` DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return Pagination::make($items, $total, $page, $perPage);
    }

    public static function countAll(): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM `users`');
    }

    public static function countCreatedSince(string $utc): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM `users` WHERE `created_at` >= ?', [$utc]);
    }

    public static function exists(string $mobile): bool
    {
        return Db::first('SELECT `id` FROM `users` WHERE `mobile` = ?', [Str::normalizeMobile($mobile)]) !== null;
    }
}
