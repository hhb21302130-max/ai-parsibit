<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;

/** شمارنده مصرف روزانه (بر مبنای شروع روز به وقت تهران) */
final class UsageRepository
{
    public const KIND_CHAT = 'chat';
    public const KIND_API = 'api';

    public static function today(): string
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone((string) config('app.timezone', 'Asia/Tehran')));
        return $now->format('Y-m-d');
    }

    public static function used(int $userId, string $kind, ?string $day = null): int
    {
        $day ??= self::today();
        $value = Db::value(
            'SELECT `count` FROM `usage_daily` WHERE `user_id` = ? AND `kind` = ? AND `day` = ?',
            [$userId, $kind, $day]
        );
        return (int) ($value ?? 0);
    }

    public static function increment(int $userId, string $kind, int $amount = 1): void
    {
        $day = self::today();
        $exists = Db::first(
            'SELECT `id` FROM `usage_daily` WHERE `user_id` = ? AND `kind` = ? AND `day` = ?',
            [$userId, $kind, $day]
        );
        if ($exists !== null) {
            Db::run('UPDATE `usage_daily` SET `count` = `count` + ? WHERE `id` = ?', [$amount, (int) $exists['id']]);
            return;
        }
        try {
            Db::insert('usage_daily', [
                'user_id' => $userId,
                'kind' => $kind,
                'day' => $day,
                'count' => $amount,
                'updated_at' => now_utc(),
            ]);
        } catch (\PDOException) {
            // درخواست همزمان: به‌روزرسانی مجدد
            Db::run(
                'UPDATE `usage_daily` SET `count` = `count` + ? WHERE `user_id` = ? AND `kind` = ? AND `day` = ?',
                [$amount, $userId, $kind, $day]
            );
        }
    }

    /** @return array{chat:int, api:int, total:int} */
    public static function todaySummary(int $userId): array
    {
        $rows = Db::all(
            'SELECT `kind`, `count` FROM `usage_daily` WHERE `user_id` = ? AND `day` = ?',
            [$userId, self::today()]
        );
        $summary = ['chat' => 0, 'api' => 0, 'total' => 0];
        foreach ($rows as $row) {
            $kind = (string) $row['kind'];
            if (isset($summary[$kind])) {
                $summary[$kind] = (int) $row['count'];
            }
        }
        $summary['total'] = $summary['chat'] + $summary['api'];
        return $summary;
    }

    public static function totalSince(string $day): int
    {
        return (int) Db::value('SELECT COALESCE(SUM(`count`), 0) FROM `usage_daily` WHERE `day` >= ?', [$day]);
    }

    /** @return array<int, array{day:string, chat:int, api:int}> */
    public static function lastDays(int $userId, int $days = 7): array
    {
        $result = [];
        $start = new \DateTimeImmutable('now', new \DateTimeZone((string) config('app.timezone', 'Asia/Tehran')));
        $start = $start->modify('-' . ($days - 1) . ' days');
        $rows = Db::all(
            'SELECT `day`, `kind`, `count` FROM `usage_daily` WHERE `user_id` = ? AND `day` >= ?',
            [$userId, $start->format('Y-m-d')]
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['day']][(string) $row['kind']] = (int) $row['count'];
        }
        for ($i = 0; $i < $days; $i++) {
            $day = $start->modify('+' . $i . ' days')->format('Y-m-d');
            $result[] = [
                'day' => $day,
                'chat' => $map[$day]['chat'] ?? 0,
                'api' => $map[$day]['api'] ?? 0,
            ];
        }
        return $result;
    }
}
