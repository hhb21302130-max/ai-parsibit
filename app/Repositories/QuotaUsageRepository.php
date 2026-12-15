<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;
use App\Support\QuotaInfo;

/**
 * مصرف محلی هر سرویس‌دهنده و مدل را در پنجره سهمیه فعلی از جدول logs می‌خواند.
 * این عدد فقط درخواست‌هایی را می‌بیند که از پارسی‌بیت رد شده‌اند.
 */
final class QuotaUsageRepository
{
    /**
     * @param array<int, array<string, mixed>> $providers
     * @param array<int, array<string, mixed>> $models
     * @return array<int, array<string, mixed>>
     */
    public static function snapshot(array $providers, array $models): array
    {
        $modelsByProvider = [];
        foreach ($models as $model) {
            $providerId = (int) ($model['provider_id'] ?? 0);
            if ($providerId > 0) {
                $modelsByProvider[$providerId][] = $model;
            }
        }

        $snapshot = [];
        foreach ($providers as $provider) {
            $providerId = (int) ($provider['id'] ?? 0);
            $slug = (string) ($provider['slug'] ?? '');
            if ($providerId <= 0) {
                continue;
            }

            $since = QuotaInfo::periodStart($slug);
            $emptyModels = [];
            foreach ($modelsByProvider[$providerId] ?? [] as $model) {
                $emptyModels[(int) $model['id']] = [
                    'requests' => 0,
                    'prompt_tokens' => 0,
                    'completion_tokens' => 0,
                    'neurons' => 0.0,
                ];
            }

            if ($since === null) {
                $snapshot[$providerId] = [
                    'since' => null,
                    'requests' => 0,
                    'prompt_tokens' => 0,
                    'completion_tokens' => 0,
                    'neurons' => 0.0,
                    'models' => $emptyModels,
                ];
                continue;
            }

            $totals = Db::first(
                'SELECT COUNT(*) AS `requests`,
                        COALESCE(SUM(`prompt_tokens`), 0) AS `prompt_tokens`,
                        COALESCE(SUM(`completion_tokens`), 0) AS `completion_tokens`
                 FROM `logs`
                 WHERE `provider_id` = ? AND `created_at` >= ?',
                [$providerId, $since]
            ) ?? [];

            $rows = Db::all(
                'SELECT `model_id`, COUNT(*) AS `requests`,
                        COALESCE(SUM(`prompt_tokens`), 0) AS `prompt_tokens`,
                        COALESCE(SUM(`completion_tokens`), 0) AS `completion_tokens`
                 FROM `logs`
                 WHERE `provider_id` = ? AND `created_at` >= ? AND `model_id` IS NOT NULL
                 GROUP BY `model_id`',
                [$providerId, $since]
            );

            $modelUsage = $emptyModels;
            foreach ($rows as $row) {
                $modelId = (int) ($row['model_id'] ?? 0);
                if ($modelId <= 0) {
                    continue;
                }
                $modelUsage[$modelId] = [
                    'requests' => (int) ($row['requests'] ?? 0),
                    'prompt_tokens' => (int) ($row['prompt_tokens'] ?? 0),
                    'completion_tokens' => (int) ($row['completion_tokens'] ?? 0),
                    'neurons' => 0.0,
                ];
            }

            $neurons = 0.0;
            foreach ($modelsByProvider[$providerId] ?? [] as $model) {
                $modelId = (int) ($model['id'] ?? 0);
                if ($modelId <= 0 || !isset($modelUsage[$modelId])) {
                    continue;
                }
                $modelNeurons = QuotaInfo::modelNeurons(
                    $slug,
                    (string) ($model['model_code'] ?? ''),
                    (int) $modelUsage[$modelId]['prompt_tokens'],
                    (int) $modelUsage[$modelId]['completion_tokens']
                );
                $modelUsage[$modelId]['neurons'] = $modelNeurons;
                $neurons += $modelNeurons;
            }

            $snapshot[$providerId] = [
                'since' => $since,
                'requests' => (int) ($totals['requests'] ?? 0),
                'prompt_tokens' => (int) ($totals['prompt_tokens'] ?? 0),
                'completion_tokens' => (int) ($totals['completion_tokens'] ?? 0),
                'neurons' => $neurons,
                'models' => $modelUsage,
            ];
        }

        return $snapshot;
    }
}
