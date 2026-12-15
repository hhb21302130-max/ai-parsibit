<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\CategoryRepository;
use App\Repositories\ModelRepository;
use App\Repositories\ProviderRepository;
use App\Support\Config;
use App\Support\Jalali;
use App\Support\Settings;

/** صفحه اصلی تک‌صفحه‌ای معرفی سامانه */
final class SiteController extends Controller
{
    public function home(Request $request): Response
    {
        $showModels = (bool) setting('show_landing_models', '1');
        $categories = CategoryRepository::publicWithModels(true);
        $providers = ProviderRepository::active();
        $allModels = ModelRepository::allWithProvider();

        $providerModels = [];
        foreach ($providers as $provider) {
            $models = array_values(array_filter(
                $allModels,
                static fn (array $model): bool => (int) $model['provider_id'] === (int) $provider['id']
                    && (int) $model['is_active'] === 1
            ));
            if ($models === []) {
                continue;
            }
            $provider['models'] = $models;
            $providerModels[] = $provider;
        }

        $plans = (array) Config::get('app.plans', []);

        $marqueeModels = [];
        $seenModels = [];
        foreach ($allModels as $model) {
            if ((int) ($model['is_active'] ?? 0) !== 1 || (int) ($model['provider_active'] ?? 1) !== 1) {
                continue;
            }

            $code = (string) ($model['model_code'] ?? '');
            $name = trim((string) ($model['display_name'] ?? ''));
            if ($name === '') {
                $name = $code;
            }
            $name = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $name));
            if ($name === '') {
                $name = $code;
            }

            $key = mb_strtolower($name);
            if (isset($seenModels[$key])) {
                continue;
            }
            $seenModels[$key] = true;
            $marqueeModels[] = [
                'name' => $name,
                'code' => $code,
                'provider' => (string) ($model['provider_name'] ?? ''),
            ];
        }

        return $this->siteView('site/home', [
            'pageTitle' => 'هوش مصنوعی پارسی بیت | چت و API رایگان هوش مصنوعی',
            'categories' => $showModels ? $categories : [],
            'providers' => $showModels ? $providerModels : [],
            'marqueeModels' => $marqueeModels,
            'plans' => $plans,
            'todayLabel' => Jalali::today('l j F Y'),
            'modelsCount' => ModelRepository::countActive(),
            'providersCount' => count($providerModels),
            'categoriesCount' => count($categories),
            'freeDailyLimit' => (int) ($plans['free']['daily_limit'] ?? 10),
            'allowDirect' => Settings::bool('allow_direct_model_access', false),
            'maxTokens' => Settings::int('max_output_tokens', 2048),
            'showModels' => $showModels,
        ]);
    }

    public function health(Request $request): Response
    {
        return $this->json([
            'status' => 'ok',
            'app' => (string) Config::get('app.name'),
            'time' => now_utc(),
        ]);
    }
}
