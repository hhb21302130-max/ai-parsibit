<?php

declare(strict_types=1);

namespace App\Support;

use App\Repositories\CategoryRepository;
use App\Repositories\ProviderKeyRepository;
use App\Repositories\ProviderRepository;
use App\Repositories\UserRepository;

/**
 * نصب، مهاجرت و داده اولیه (قابل اجرا از CLI و تست)
 */
final class Installer
{
    /** اجرای فایل schema مربوط به درایور فعلی */
    public static function migrate(): int
    {
        $driver = Db::driver();
        $file = BASE_PATH . '/database/schema/' . ($driver === 'mysql' ? 'mysql' : 'sqlite') . '.sql';
        if (!is_file($file)) {
            throw new \RuntimeException('فایل ساختار دیتابیس یافت نشد: ' . $file);
        }

        $sql = (string) file_get_contents($file);
        // حذف خطوط کامنت
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;

        $count = 0;
        foreach (explode(';', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement === '') {
                continue;
            }
            Db::pdo()->exec($statement);
            $count++;
        }

        Settings::forgetCache();
        return $count;
    }

    /** ثبت مقادیر پیش‌فرض تنظیمات */
    public static function seedSettings(): void
    {
        foreach ((array) Config::get('settings.defaults', []) as $key => $value) {
            $exists = Db::first('SELECT `id` FROM `settings` WHERE `name` = ?', [$key]);
            if ($exists === null) {
                Db::insert('settings', [
                    'name' => $key,
                    'value' => (string) $value,
                    'updated_at' => now_utc(),
                ]);
            }
        }
        Settings::forgetCache();
    }

    /**
     * درج سرویس‌دهنده‌ها، مدل‌ها و دسته‌ها (idempotent)
     *
     * @return array{providers:int, models:int, categories:int, keys:int}
     */
    public static function seedCatalog(bool $withKeys = false): array
    {
        $config = (array) require BASE_PATH . '/config/providers.seed.php';
        $categoryKeyMap = (array) ($config['category_keys'] ?? []);
        $now = now_utc();

        $categoryIds = [];
        $categoriesCount = 0;
        foreach ((array) ($config['categories'] ?? []) as $category) {
            $existing = CategoryRepository::findBySlug((string) $category['slug']);
            if ($existing === null) {
                $categoryIds[(string) $category['slug']] = CategoryRepository::create([
                    'slug' => (string) $category['slug'],
                    'name_fa' => (string) $category['name_fa'],
                    'description' => (string) ($category['description'] ?? ''),
                    'is_active' => 1,
                    'sort_order' => (int) ($category['sort_order'] ?? 100),
                ]);
                $categoriesCount++;
            } else {
                $categoryIds[(string) $category['slug']] = (int) $existing['id'];
            }
        }

        $providersCount = 0;
        $modelsCount = 0;
        $keysCount = 0;

        foreach ((array) ($config['providers'] ?? []) as $providerSeed) {
            $provider = ProviderRepository::findBySlug((string) $providerSeed['slug']);
            $extra = [];
            foreach ((array) ($providerSeed['extra'] ?? []) as $extraKey => $extraValue) {
                if ($extraValue !== '' && $extraValue !== null) {
                    $extra[$extraKey] = $extraValue;
                }
            }

            if ($provider === null) {
                $providerId = ProviderRepository::create([
                    'name_fa' => (string) $providerSeed['name_fa'],
                    'slug' => (string) $providerSeed['slug'],
                    'driver_type' => (string) $providerSeed['driver'],
                    'base_url' => (string) ($providerSeed['base_url'] ?? ''),
                    'site_url' => (string) ($providerSeed['site_url'] ?? ''),
                    'extra_config' => $extra === [] ? '' : (string) json_encode($extra, JSON_UNESCAPED_UNICODE),
                    'is_active' => (int) ($providerSeed['is_active'] ?? 1),
                    'sort_order' => (int) ($providerSeed['sort_order'] ?? 100),
                ]);
                $providersCount++;
            } else {
                $providerId = (int) $provider['id'];
                ProviderRepository::update($providerId, [
                    'name_fa' => (string) $providerSeed['name_fa'],
                    'driver_type' => (string) $providerSeed['driver'],
                    'base_url' => (string) ($providerSeed['base_url'] ?? ''),
                    'site_url' => (string) ($providerSeed['site_url'] ?? ''),
                    'extra_config' => $extra === [] ? (string) ($provider['extra_config'] ?? '') : (string) json_encode($extra, JSON_UNESCAPED_UNICODE),
                    'sort_order' => (int) ($providerSeed['sort_order'] ?? 100),
                ]);
            }

            $modelIdByCode = [];
            foreach ((array) ($providerSeed['models'] ?? []) as $modelSeed) {
                $existingModel = Db::first(
                    'SELECT * FROM `models` WHERE `provider_id` = ? AND `model_code` = ?',
                    [$providerId, (string) $modelSeed['code']]
                );

                $payload = [
                    'provider_id' => $providerId,
                    'model_code' => (string) $modelSeed['code'],
                    'display_name' => (string) ($modelSeed['name'] ?? $modelSeed['code']),
                    'display_name_fa' => (string) ($modelSeed['name_fa'] ?? ''),
                    'supports_json' => (int) ($modelSeed['json'] ?? 0),
                    'supports_stream' => (int) ($modelSeed['stream'] ?? 1),
                    'context_window' => (int) ($modelSeed['context'] ?? 0),
                    'max_output_tokens' => (int) ($modelSeed['max_tokens'] ?? 0),
                    'is_active' => (int) ($modelSeed['is_active'] ?? 1),
                    'is_direct' => (int) ($modelSeed['is_direct'] ?? 1),
                    'notes' => (string) ($modelSeed['notes'] ?? ''),
                ];

                if ($existingModel === null) {
                    $modelId = \App\Repositories\ModelRepository::create($payload);
                    $modelsCount++;
                } else {
                    $modelId = (int) $existingModel['id'];
                    \App\Repositories\ModelRepository::update($modelId, $payload);
                }
                $modelIdByCode[(string) $modelSeed['code']] = $modelId;

                // عضویت در دسته‌ها با اولویت
                foreach ((array) ($modelSeed['cats'] ?? []) as $shortKey => $priority) {
                    $slug = $categoryKeyMap[(string) $shortKey] ?? null;
                    if ($slug === null || !isset($categoryIds[$slug])) {
                        continue;
                    }
                    $categoryId = $categoryIds[$slug];
                    $exists = Db::first(
                        'SELECT `id` FROM `category_models` WHERE `category_id` = ? AND `model_id` = ?',
                        [$categoryId, $modelId]
                    );
                    if ($exists === null) {
                        Db::insert('category_models', [
                            'category_id' => $categoryId,
                            'model_id' => $modelId,
                            'priority' => max(1, (int) $priority),
                            'created_at' => $now,
                        ]);
                    } else {
                        Db::update('category_models', ['priority' => max(1, (int) $priority)], '`id` = ?', [(int) $exists['id']]);
                    }
                }
            }

            if ($withKeys) {
                $keysCount += self::seedKeysForProvider($providerId, (string) $providerSeed['slug']);
            }
        }

        return [
            'providers' => $providersCount,
            'models' => $modelsCount,
            'categories' => $categoriesCount,
            'keys' => $keysCount,
        ];
    }

    /**
     * غیرفعال کردن شناسه مدل‌هایی که سرویس‌دهنده بازنشسته کرده است.
     * @return int تعداد مدل‌هایی که در این اجرا غیرفعال شدند
     */
    public static function retireModels(): int
    {
        $config = (array) require BASE_PATH . '/config/providers.seed.php';
        $codes = array_values(array_filter(array_map('strval', (array) ($config['retired_models'] ?? []))));
        if ($codes === []) {
            return 0;
        }

        $placeholders = implode(', ', array_fill(0, count($codes), '?'));
        $rows = Db::all(
            "SELECT `id` FROM `models` WHERE `model_code` IN ($placeholders) AND `is_active` = 1",
            $codes
        );

        foreach ($rows as $row) {
            \App\Repositories\ModelRepository::update((int) $row['id'], ['is_active' => 0]);
        }

        return count($rows);
    }

    /**
     * بازیابی سلامت مدل‌های فعال و سرویس‌دهنده‌ها (برای دکمه «رفع خطا و به‌روزرسانی» پنل).
     * @return int تعداد مدل‌هایی که وضعیت آن‌ها سالم شد
     */
    public static function restoreCatalogHealth(): int
    {
        $rows = Db::all(
            "SELECT `id` FROM `models` WHERE `is_active` = 1 AND (`health_status` <> 'healthy' OR `cooldown_until` IS NOT NULL)"
        );

        foreach ($rows as $row) {
            \App\Repositories\ModelRepository::markHealthy((int) $row['id']);
        }

        Db::update('providers', [
            'health_status' => 'healthy',
            'cooldown_until' => null,
            'consecutive_failures' => 0,
            'last_error_code' => null,
            'last_error_message' => null,
            'updated_at' => now_utc(),
        ], '`is_active` = 1');

        return count($rows);
    }

    /** ثبت کلیدهای موجود در فایل محلی برای یک سرویس‌دهنده */
    public static function seedKeysForProvider(int $providerId, string $slug): int
    {
        $path = BASE_PATH . '/config/provider-keys.local.php';
        if (!is_file($path)) {
            return 0;
        }
        $keysConfig = require $path;
        if (!is_array($keysConfig) || !isset($keysConfig[$slug]) || !is_array($keysConfig[$slug])) {
            return 0;
        }

        $inserted = 0;
        foreach ($keysConfig[$slug] as $item) {
            $key = trim((string) ($item['key'] ?? ''));
            if ($key === '') {
                continue;
            }
            $hint = Str::maskKey($key);
            $exists = Db::first(
                'SELECT `id` FROM `provider_keys` WHERE `provider_id` = ? AND `key_hint` = ?',
                [$providerId, $hint]
            );
            if ($exists !== null) {
                continue;
            }
            ProviderKeyRepository::store(
                $providerId,
                $key,
                (string) ($item['label'] ?? 'کلید اصلی'),
                (array) ($item['extra'] ?? [])
            );
            $inserted++;
        }
        return $inserted;
    }

    /** ساخت مدیر سیستم در صورت نبود هیچ مدیری */
    public static function ensureAdmin(string $mobile, string $password, string $firstName = 'مدیر', string $lastName = 'سیستم'): bool
    {
        $admin = Db::first("SELECT `id` FROM `users` WHERE `role` = 'admin' LIMIT 1");
        if ($admin !== null) {
            return false;
        }

        $existing = UserRepository::findByMobile($mobile);
        if ($existing !== null) {
            UserRepository::update((int) $existing['id'], [
                'role' => 'admin',
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'is_active' => 1,
            ]);
            return true;
        }

        UserRepository::create([
            'mobile' => $mobile,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'admin',
            'plan' => 'monthly',
            'is_active' => 1,
            'chat_daily_limit' => 0,
            'api_daily_limit' => 0,
            'font_weight' => 400,
        ]);
        return true;
    }

    /** دموی کامل برای محیط تست */
    public static function install(bool $withKeys = false): array
    {
        $statements = self::migrate();
        self::seedSettings();
        $catalog = self::seedCatalog($withKeys);
        $catalog['retired'] = self::retireModels();
        return ['statements' => $statements] + $catalog;
    }
}
