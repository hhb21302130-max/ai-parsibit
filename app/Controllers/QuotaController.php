<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\ModelRepository;
use App\Repositories\ProviderRepository;
use App\Repositories\QuotaUsageRepository;
use App\Support\QuotaInfo;

/** صفحه «سهمیه و مصرف»: سقف رایگان هر سرویس، ریست و مصرف محلی */
final class QuotaController extends Controller
{
    public function index(Request $request): Response
    {
        $providers = ProviderRepository::all(false);
        $models = ModelRepository::allWithProvider();
        $snapshot = QuotaUsageRepository::snapshot($providers, $models);

        $modelsByProvider = [];
        foreach ($models as $model) {
            if ((int) ($model['is_active'] ?? 0) !== 1) {
                continue;
            }
            $modelsByProvider[(int) $model['provider_id']][] = $model;
        }

        $cards = [];
        foreach ($providers as $provider) {
            if ((int) ($provider['is_active'] ?? 1) !== 1) {
                continue;
            }
            $providerId = (int) $provider['id'];
            $providerModels = $modelsByProvider[$providerId] ?? [];
            if ($providerModels === []) {
                continue;
            }

            $modelRows = [];
            foreach ($providerModels as $model) {
                $modelRows[] = [
                    'model' => $model,
                    'quota' => QuotaInfo::forModel($model, $snapshot),
                ];
            }

            $cards[] = [
                'provider' => QuotaInfo::providerCard($provider, $snapshot, $providerModels),
                'models' => $modelRows,
            ];
        }

        $quotaMap = [];
        foreach ($models as $model) {
            $quotaMap[(int) $model['id']] = QuotaInfo::forModel($model, $snapshot);
        }

        return $this->view('panel/quota/index', [
            'pageTitle' => 'سهمیه و مصرف',
            'cards' => $cards,
            'quotaMap' => $quotaMap,
            'checkedAt' => QuotaInfo::CHECKED_AT,
        ]);
    }
}
