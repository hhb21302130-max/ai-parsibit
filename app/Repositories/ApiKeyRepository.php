<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;
use App\Support\Str;

/** کلیدهای API کاربران (توکن دسترسی به /v1/chat/completions) */
final class ApiKeyRepository
{
    /**
     * ساخت توکن جدید؛ متن کامل توکن فقط یک بار برگردانده می‌شود.
     *
     * @return array{id:int, token:string, prefix:string}
     */
    public static function create(int $userId, string $name = 'کلید اصلی'): array
    {
        $token = 'pb-' . Str::token(24);
        $prefix = substr($token, 0, 11);
        $id = Db::insert('api_keys', [
            'user_id' => $userId,
            'name' => $name,
            'token_prefix' => $prefix,
            'token_hash' => hash('sha256', $token),
            'is_active' => 1,
            'created_at' => now_utc(),
            'updated_at' => now_utc(),
        ]);

        return ['id' => $id, 'token' => $token, 'prefix' => $prefix];
    }

    /** @return array<string, mixed>|null */
    public static function findByToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        return Db::first(
            'SELECT * FROM `api_keys` WHERE `token_hash` = ? AND `is_active` = 1',
            [hash('sha256', $token)]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public static function forUser(int $userId): array
    {
        return Db::all('SELECT * FROM `api_keys` WHERE `user_id` = ? ORDER BY `id` ASC', [$userId]);
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        return Db::first('SELECT * FROM `api_keys` WHERE `id` = ?', [$id]);
    }

    public static function touch(int $id): void
    {
        Db::update('api_keys', ['last_used_at' => now_utc()], '`id` = ?', [$id]);
    }

    public static function revoke(int $id, ?int $userId = null): void
    {
        $sql = 'UPDATE `api_keys` SET `is_active` = 0, `updated_at` = ? WHERE `id` = ?';
        $params = [now_utc(), $id];
        if ($userId !== null) {
            $sql .= ' AND `user_id` = ?';
            $params[] = $userId;
        }
        Db::run($sql, $params);
    }

    public static function activeCount(int $userId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM `api_keys` WHERE `user_id` = ? AND `is_active` = 1', [$userId]);
    }

    /** @return array<int, array<string, mixed>> */
    public static function withUser(): array
    {
        return Db::all(
            'SELECT k.*, u.`mobile`, u.`first_name`, u.`last_name`
             FROM `api_keys` k JOIN `users` u ON u.`id` = k.`user_id`
             ORDER BY k.`id` DESC LIMIT 200'
        );
    }
}
