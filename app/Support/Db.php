<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use PDOException;
use RuntimeException;

/** لایه دسترسی به دیتابیس با PDO (SQLite برای لوکال، MySQL برای هاست) */
final class Db
{
    private static ?PDO $pdo = null;
    private static ?string $driver = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $config = (array) Config::get('database', []);
        $driver = (string) ($config['driver'] ?? 'sqlite');
        self::$driver = $driver;

        try {
            if ($driver === 'mysql') {
                $my = (array) ($config['mysql'] ?? []);
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    $my['host'] ?? '127.0.0.1',
                    (int) ($my['port'] ?? 3306),
                    $my['database'] ?? '',
                    $my['charset'] ?? 'utf8mb4'
                );
                $pdo = new PDO($dsn, (string) ($my['username'] ?? ''), (string) ($my['password'] ?? ''), [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } else {
                $path = (string) ($config['sqlite']['path'] ?? BASE_PATH . '/storage/database.sqlite');
                $dir = dirname($path);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                $pdo = new PDO('sqlite:' . $path, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                $pdo->exec('PRAGMA journal_mode = WAL');
                $pdo->exec('PRAGMA busy_timeout = 5000');
                $pdo->exec('PRAGMA foreign_keys = ON');
            }
        } catch (PDOException $e) {
            throw new RuntimeException('اتصال به دیتابیس ناموفق بود: ' . $e->getMessage(), 0, $e);
        }

        self::$pdo = $pdo;
        return $pdo;
    }

    public static function driver(): string
    {
        if (self::$driver === null) {
            self::pdo();
        }
        return (string) self::$driver;
    }

    /** @param array<string|int, mixed> $params */
    public static function run(string $sql, array $params = []): \PDOStatement
    {
        $statement = self::pdo()->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    /**
     * @param array<string|int, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    /**
     * @param array<string|int, mixed> $params
     * @return array<string, mixed>|null
     */
    public static function first(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** @param array<string|int, mixed> $params */
    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /** @param array<string, mixed> $data */
    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $sql = 'INSERT INTO ' . self::quote($table) . ' (' . implode(', ', array_map([self::class, 'quote'], $columns)) . ')'
            . ' VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')';
        self::run($sql, array_values($data));
        return (int) self::pdo()->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string|int, mixed> $params
     */
    public static function update(string $table, array $data, string $where, array $params = []): int
    {
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = self::quote($column) . ' = ?';
        }
        $sql = 'UPDATE ' . self::quote($table) . ' SET ' . implode(', ', $sets) . ' WHERE ' . $where;
        return self::run($sql, array_merge(array_values($data), $params))->rowCount();
    }

    /** @param array<string|int, mixed> $params */
    public static function delete(string $table, string $where, array $params = []): int
    {
        return self::run('DELETE FROM ' . self::quote($table) . ' WHERE ' . $where, $params)->rowCount();
    }

    public static function quote(string $identifier): string
    {
        return '`' . str_replace('`', '', $identifier) . '`';
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $callback();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** فقط برای تست‌ها: قطع اتصال و اجازه اتصال مجدد با تنظیمات جدید */
    public static function reset(): void
    {
        self::$pdo = null;
        self::$driver = null;
    }
}
