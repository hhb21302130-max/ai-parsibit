<?php

declare(strict_types=1);

namespace App\Support;

use Throwable;

/** تنظیمات پویا با کش در حافظه و بازگشت به مقادیر پیش‌فرض */
final class Settings
{
    /** @var array<string, string>|null */
    private static ?array $values = null;

    /** @return array<string, string> */
    public static function all(): array
    {
        if (self::$values !== null) {
            return self::$values;
        }

        $defaults = (array) Config::get('settings.defaults', []);
        self::$values = array_map('strval', $defaults);

        try {
            $rows = Db::all('SELECT `name`, `value` FROM `settings`');
            foreach ($rows as $row) {
                self::$values[(string) $row['name']] = (string) $row['value'];
            }
        } catch (Throwable) {
            // اگر دیتابیس هنوز نصب نشده باشد، مقادیر پیش‌فرض استفاده می‌شود.
        }

        return self::$values;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return $all[$key] ?? $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key, $default ? '1' : '0');
        return in_array((string) $value, ['1', 'true', 'on', 'yes'], true);
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key, (string) $default);
        return is_numeric($value) ? (int) $value : $default;
    }

    /** @return list<int> */
    public static function intList(string $key, array $default = []): array
    {
        $raw = (string) self::get($key, implode(',', $default));
        $items = array_filter(array_map('trim', explode(',', $raw)), static fn (string $v): bool => $v !== '');
        return array_values(array_map('intval', $items));
    }

    public static function set(string $key, string $value): void
    {
        $exists = Db::first('SELECT `id` FROM `settings` WHERE `name` = ?', [$key]);
        if ($exists !== null) {
            Db::update('settings', ['value' => $value, 'updated_at' => now_utc()], '`name` = ?', [$key]);
        } else {
            Db::insert('settings', ['name' => $key, 'value' => $value, 'updated_at' => now_utc()]);
        }
        if (self::$values === null) {
            self::all();
        }
        self::$values[$key] = $value;
    }

    public static function forgetCache(): void
    {
        self::$values = null;
    }
}
