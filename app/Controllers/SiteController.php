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

/** صفحه اصلی تک‌صفحه‌ای معرفی سامانه */
final class SiteController extends Controller
{
    public function home(Request $request): Response
    {
        $showModels = (bool) setting('show_landing_models', '1');
        $categories = CategoryRepository::publicWithModels(true);
        $providers = ProviderRepository::active();

        $providerModels = [];
        foreach ($providers as $provider) {
            $models = array_filter(
                ModelRepository::allWithProvider(),
                static fn (array $model): bool => (int) $model['provider_id'] === (int) $provider['id']
            );
            $provider['models'] = array_values($models);
            $providerModels[] = $provider;
        }

        return $this->siteView('site/home', [
            'pageTitle' => 'هوش مصنوعی پارسی بیت | API رایگان هوش مصنوعی',
            'categories' => $showModels ? $categories : [],
            'providers' => $providerModels,
            'plans' => (array) Config::get('app.plans', []),
            'todayLabel' => Jalali::today('l j F Y'),
            'modelsCount' => ModelRepository::countAll(),
            'providersCount' => count($providers),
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
