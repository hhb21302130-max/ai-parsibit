<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;

/** دسته‌بندی‌ها = مدل‌های مجازی (parsibit-auto، parsibit-fast، ...) */
final class CategoryRepository
{
    /** @return array<int, array<string, mixed>> */
    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM `category_models` cm WHERE cm.`category_id` = c.`id`) AS `models_count`
                FROM `categories` c';
        if ($onlyActive) {
            $sql .= ' WHERE c.`is_active` = 1';
        }
        $sql .= ' ORDER BY c.`sort_order` ASC, c.`id` ASC';
        return Db::all($sql);
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        return Db::first('SELECT * FROM `categories` WHERE `id` = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public static function findBySlug(string $slug): ?array
    {
        return Db::first('SELECT * FROM `categories` WHERE `slug` = ?', [$slug]);
    }

    public static function create(array $data): int
    {
        $now = now_utc();
        return Db::insert('categories', [
            'slug' => (string) $data['slug'],
            'name_fa' => (string) $data['name_fa'],
            'description' => (string) ($data['description'] ?? ''),
            'is_active' => (int) ($data['is_active'] ?? 1),
            'sort_order' => (int) ($data['sort_order'] ?? 100),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public static function update(int $id, array $data): void
    {
        $data['updated_at'] = now_utc();
        Db::update('categories', $data, '`id` = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Db::transaction(static function () use ($id): void {
            Db::delete('category_models', '`category_id` = ?', [$id]);
            Db::delete('categories', '`id` = ?', [$id]);
        });
    }

    /**
     * مدل‌های یک دسته به ترتیب اولویت (فقط مدل‌های فعال)
     *
     * @return array<int, array<string, mixed>>
     */
    public static function modelsFor(int $categoryId): array
    {
        return Db::all(
            'SELECT m.*, p.`name_fa` AS `provider_name`, p.`slug` AS `provider_slug`, cm.`priority`
             FROM `category_models` cm
             JOIN `models` m ON m.`id` = cm.`model_id`
             JOIN `providers` p ON p.`id` = m.`provider_id`
             WHERE cm.`category_id` = ?
             ORDER BY cm.`priority` ASC, m.`id` ASC',
            [$categoryId]
        );
    }

    /**
     * لیست کامل مدل‌ها با اولویت در این دسته (برای فرم ویرایش)
     *
     * @return array<int, array<string, mixed>>
     */
    public static function modelsWithSelection(int $categoryId): array
    {
        return Db::all(
            'SELECT m.`id`, m.`model_code`, m.`display_name`, m.`display_name_fa`, m.`is_active`,
                    p.`name_fa` AS `provider_name`,
                    (SELECT cm.`priority` FROM `category_models` cm WHERE cm.`category_id` = ? AND cm.`model_id` = m.`id`) AS `priority`
             FROM `models` m JOIN `providers` p ON p.`id` = m.`provider_id`
             ORDER BY p.`sort_order` ASC, m.`id` ASC',
            [$categoryId]
        );
    }

    /**
     * همگام‌سازی مدل‌های دسته با اولویت‌ها
     *
     * @param array<int, int> $priorities [model_id => priority]
     */
    public static function syncModels(int $categoryId, array $priorities): void
    {
        Db::transaction(static function () use ($categoryId, $priorities): void {
            Db::delete('category_models', '`category_id` = ?', [$categoryId]);
            foreach ($priorities as $modelId => $priority) {
                if ((int) $modelId <= 0) {
                    continue;
                }
                Db::insert('category_models', [
                    'category_id' => $categoryId,
                    'model_id' => (int) $modelId,
                    'priority' => max(1, (int) $priority),
                    'created_at' => now_utc(),
                ]);
            }
        });
    }

    /** @return array<int, array<string, mixed>> */
    public static function forModel(int $modelId): array
    {
        return Db::all(
            'SELECT c.*, cm.`priority` FROM `category_models` cm
             JOIN `categories` c ON c.`id` = cm.`category_id`
             WHERE cm.`model_id` = ? ORDER BY c.`sort_order` ASC',
            [$modelId]
        );
    }

    /**
     * دسته‌ها همراه با مدل‌های فعال برای صفحه اصلی و /v1/models
     *
     * @return array<int, array<string, mixed>>
     */
    public static function publicWithModels(bool $onlyHealthy = false): array
    {
        $categories = self::all(true);
        foreach ($categories as &$category) {
            $models = Db::all(
                'SELECT m.`model_code`, m.`display_name`, m.`display_name_fa`, m.`supports_json`, m.`context_window`,
                        p.`name_fa` AS `provider_name`, p.`slug` AS `provider_slug`, cm.`priority`
                 FROM `category_models` cm
                 JOIN `models` m ON m.`id` = cm.`model_id`
                 JOIN `providers` p ON p.`id` = m.`provider_id`
                 WHERE cm.`category_id` = ? AND m.`is_active` = 1 AND p.`is_active` = 1'
                . ($onlyHealthy ? " AND m.`health_status` = 'healthy' AND p.`health_status` = 'healthy'" : '')
                . ' ORDER BY cm.`priority` ASC, m.`id` ASC',
                [(int) $category['id']]
            );
            $category['models'] = $models;
        }
        unset($category);
        return $categories;
    }

    public static function countAll(): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM `categories`');
    }
}
