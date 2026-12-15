<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\CategoryRepository;
use App\Repositories\ModelRepository;
use App\Repositories\ProviderKeyRepository;
use App\Repositories\ProviderRepository;
use App\Repositories\QuotaUsageRepository;
use App\Services\ProviderTester;
use App\Support\Installer;
use App\Support\ModelInfo;
use App\Support\QuotaInfo;

/** مدیریت مدل‌های واقعی + تست سریع */
final class ModelController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'provider_id' => $request->int('provider_id'),
            'category_id' => $request->int('category_id'),
            'health' => $request->string('health'),
            'q' => $request->string('q'),
        ];

        $page = max(1, $request->int('page', 1));
        $result = ModelRepository::paginate($filters, $page, 25);
        $categoryMap = ModelRepository::categoriesForModels(array_map(
            static fn (array $model): int => (int) $model['id'],
            $result['items']
        ));
        $freeDailyLimit = (int) config('app.plans.free.daily_limit', 10);
        $modelInfo = [];
        foreach ($result['items'] as $model) {
            $modelInfo[(int) $model['id']] = ModelInfo::forModel($model, $freeDailyLimit);
        }

        $providers = ProviderRepository::all(false);
        $allModels = ModelRepository::allWithProvider();
        $quotaSnapshot = QuotaUsageRepository::snapshot($providers, $allModels);
        $quotaMap = [];
        foreach ($allModels as $model) {
            $quotaMap[(int) $model['id']] = QuotaInfo::forModel($model, $quotaSnapshot);
        }

        return $this->view('panel/models/index', [
            'pageTitle' => 'لیست مدل‌ها',
            'models' => $result,
            'categoryMap' => $categoryMap,
            'modelInfo' => $modelInfo,
            'quotaMap' => $quotaMap,
            'providers' => $providers,
            'categories' => CategoryRepository::all(),
            'filters' => $filters,
            'counts' => [
                'total' => ModelRepository::countAll(),
                'healthy' => ModelRepository::countHealthy(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $providerId = $request->int('provider_id');
        return $this->view('panel/models/form', [
            'pageTitle' => 'افزودن مدل',
            'model' => null,
            'providerId' => $providerId,
            'providers' => ProviderRepository::all(false),
            'categories' => CategoryRepository::all(),
            'selected' => [],
            'action' => url('/panel/models'),
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request, '/panel/models/create');
        if ($data instanceof Response) {
            return $data;
        }

        $modelId = ModelRepository::create($data);
        $this->syncCategories($modelId, $request);

        return $this->success('مدل «' . $data['model_code'] . '» اضافه شد.', '/panel/models');
    }

    public function edit(Request $request, string $id): Response
    {
        $model = ModelRepository::find((int) $id);
        if ($model === null) {
            return $this->error('مدل یافت نشد.', '/panel/models');
        }

        $selected = [];
        foreach (CategoryRepository::forModel((int) $model['id']) as $category) {
            $selected[(int) $category['id']] = (int) $category['priority'];
        }

        return $this->view('panel/models/form', [
            'pageTitle' => 'ویرایش مدل',
            'model' => $model,
            'providerId' => (int) $model['provider_id'],
            'providers' => ProviderRepository::all(false),
            'categories' => CategoryRepository::all(),
            'selected' => $selected,
            'action' => url('/panel/models/' . $model['id']),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $model = ModelRepository::find((int) $id);
        if ($model === null) {
            return $this->error('مدل یافت نشد.', '/panel/models');
        }

        $data = $this->validated($request, '/panel/models/' . $id . '/edit');
        if ($data instanceof Response) {
            return $data;
        }

        ModelRepository::update((int) $model['id'], $data);
        $this->syncCategories((int) $model['id'], $request);

        return $this->success('تغییرات مدل ذخیره شد.', '/panel/models');
    }

    public function destroy(Request $request, string $id): Response
    {
        $model = ModelRepository::find((int) $id);
        if ($model === null) {
            return $this->error('مدل یافت نشد.', '/panel/models');
        }
        ModelRepository::delete((int) $model['id']);
        return $this->success('مدل حذف شد.', '/panel/models');
    }

    public function test(Request $request, string $id): Response
    {
        return $this->json(ProviderTester::testModel((int) $id));
    }

    /** به‌روزرسانی کاتالوگ پیش‌فرض، بازنشسته‌کردن مدل‌های قدیمی و رفع خطاهای موقت */
    public function refreshCatalog(Request $request): Response
    {
        $catalog = Installer::seedCatalog(false);
        $retired = Installer::retireModels();
        $restored = Installer::restoreCatalogHealth();
        $revived = ProviderKeyRepository::reviveDisabled();

        $message = 'کاتالوگ به‌روزرسانی شد: '
            . fa_digits((string) $catalog['models']) . ' مدل جدید، '
            . fa_digits((string) $retired) . ' مدل بازنشسته، '
            . fa_digits((string) $restored) . ' مدل بازیابی‌شده و '
            . fa_digits((string) $revived) . ' کلید دوباره فعال شد.';

        return $this->success($message, '/panel/models');
    }

    public function reset(Request $request, string $id): Response
    {
        $model = ModelRepository::find((int) $id);
        if ($model === null) {
            return $this->error('مدل یافت نشد.', '/panel/models');
        }
        ModelRepository::markHealthy((int) $model['id']);
        return $this->success('وضعیت مدل به «سالم» بازگردانده شد.', '/panel/models');
    }

    /** @return array<string, mixed>|Response */
    private function validated(Request $request, string $redirectTo): array|Response
    {
        [$data, $errors] = $this->validateRequest($request, [
            'provider_id' => 'required|int',
            'model_code' => 'required|max:200',
            'display_name' => 'nullable|max:200',
            'display_name_fa' => 'nullable|max:200',
            'context_window' => 'nullable|int',
            'max_output_tokens' => 'nullable|int',
            'notes' => 'nullable|max:500',
        ], [
            'provider_id' => 'سرویس‌دهنده',
            'model_code' => 'شناسه مدل',
        ]);

        if ($errors !== []) {
            return $this->failedValidation($errors, $request->all(), $redirectTo);
        }

        if (ProviderRepository::find((int) $data['provider_id']) === null) {
            return $this->failedValidation(['provider_id' => 'سرویس‌دهنده انتخاب‌شده معتبر نیست.'], $request->all(), $redirectTo);
        }

        return [
            'provider_id' => (int) $data['provider_id'],
            'model_code' => (string) $data['model_code'],
            'display_name' => (string) ($data['display_name'] ?? $data['model_code']),
            'display_name_fa' => (string) ($data['display_name_fa'] ?? ''),
            'context_window' => (int) ($data['context_window'] ?? 0),
            'max_output_tokens' => (int) ($data['max_output_tokens'] ?? 0),
            'supports_json' => $request->bool('supports_json') ? 1 : 0,
            'supports_stream' => $request->bool('supports_stream') ? 1 : 0,
            'is_active' => $request->bool('is_active') ? 1 : 0,
            'is_direct' => $request->bool('is_direct') ? 1 : 0,
            'notes' => (string) ($data['notes'] ?? ''),
        ];
    }

    private function syncCategories(int $modelId, Request $request): void
    {
        $priorities = $request->input('category_priority', []);
        if (!is_array($priorities)) {
            return;
        }

        $existing = [];
        foreach (CategoryRepository::all() as $category) {
            $value = $priorities[(string) $category['id']] ?? $priorities[(int) $category['id']] ?? null;
            if ($value === null || trim((string) $value) === '') {
                continue;
            }
            if ((int) $value > 0) {
                $existing[(int) $category['id']] = (int) $value;
            }
        }

        // برای هر دسته، لیست فعلی مدل‌ها را به‌روزرسانی می‌کنیم (افزودن/حذف/تغییر اولویت)
        foreach (CategoryRepository::all() as $category) {
            $categoryId = (int) $category['id'];
            $current = CategoryRepository::modelsFor($categoryId);
            $map = [];
            foreach ($current as $row) {
                $map[(int) $row['id']] = (int) $row['priority'];
            }
            if (isset($existing[$categoryId])) {
                $map[$modelId] = $existing[$categoryId];
            } else {
                unset($map[$modelId]);
            }
            if ($map !== []) {
                CategoryRepository::syncModels($categoryId, $map);
            } else {
                CategoryRepository::syncModels($categoryId, []);
            }
        }
    }
}
