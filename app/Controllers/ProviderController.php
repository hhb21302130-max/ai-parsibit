<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\ProviderKeyRepository;
use App\Repositories\ProviderRepository;
use App\Services\BulkKeyImporter;
use App\Services\Gateway\AdapterFactory;
use App\Services\ProviderTester;
use App\Support\Settings;
use App\Support\Str;

/** مدیریت سرویس‌دهنده‌ها و کلیدهای API آن‌ها */
final class ProviderController extends Controller
{
    public function index(Request $request): Response
    {
        $providers = ProviderRepository::all();
        $keys = [];
        foreach ($providers as $provider) {
            $keys[(int) $provider['id']] = ProviderKeyRepository::forProvider((int) $provider['id']);
        }

        return $this->view('panel/providers/index', [
            'pageTitle' => 'لیست سایت‌ها (سرویس‌دهنده‌ها)',
            'providers' => $providers,
            'keys' => $keys,
            'drivers' => AdapterFactory::options(),
            'stats' => [
                'total' => count($providers),
                'active' => count(array_filter($providers, static fn (array $p): bool => (int) $p['is_active'] === 1)),
                'problems' => ProviderKeyRepository::countProblems(),
            ],
        ]);
    }

    /** فرم درج گروهی کلیدها (جایگزین CLI روی هاست اشتراکی) */
    public function importForm(Request $request): Response
    {
        $providers = ProviderRepository::all();
        $existing = [];
        foreach ($providers as $provider) {
            $existing[(int) $provider['id']] = ProviderKeyRepository::forProvider((int) $provider['id']);
        }

        return $this->view('panel/providers/import', [
            'pageTitle' => 'درج گروهی کلیدهای API',
            'providers' => $providers,
            'existingKeys' => $existing,
        ]);
    }

    /** ثبت همه کلیدهای فرم در یک درخواست */
    public function importStore(Request $request): Response
    {
        $keys = $request->input('keys', []);
        $accountIds = $request->input('account_ids', []);
        $keys = is_array($keys) ? $keys : [];
        $accountIds = is_array($accountIds) ? $accountIds : [];

        $result = BulkKeyImporter::import($keys, $accountIds);

        if ($result['added'] === 0 && $result['skipped'] === 0 && $result['invalid'] === 0) {
            return $this->error('هیچ کلیدی وارد نشد؛ حداقل یک کلید را در فرم بگذارید.', '/panel/providers/import');
        }

        $message = 'درج گروهی: ' . fa_digits((string) $result['added']) . ' کلید جدید اضافه شد';
        if ($result['skipped'] > 0) {
            $message .= '، ' . fa_digits((string) $result['skipped']) . ' کلید تکراری بود';
        }
        if ($result['restored'] > 0) {
            $message .= ' ( ' . fa_digits((string) $result['restored']) . ' کلید غیرفعال دوباره فعال شد)';
        }
        if ($result['invalid'] > 0) {
            $message .= '، ' . fa_digits((string) $result['invalid']) . ' کلید نامعتبر بود';
        }

        return $this->success($message, '/panel/providers/import');
    }

    public function create(Request $request): Response
    {
        return $this->view('panel/providers/form', [
            'pageTitle' => 'افزودن سرویس‌دهنده',
            'provider' => null,
            'drivers' => AdapterFactory::options(),
            'action' => url('/panel/providers'),
        ]);
    }

    public function store(Request $request): Response
    {
        [$data, $errors] = $this->validateRequest($request, [
            'name_fa' => 'required|max:120',
            'slug' => 'required|alpha_dash|max:60',
            'driver_type' => 'required|in:' . implode(',', array_keys(AdapterFactory::options())),
            'base_url' => 'nullable|url|max:255',
            'site_url' => 'nullable|url|max:255',
            'sort_order' => 'nullable|int',
            'account_id' => 'nullable|max:120',
        ], [
            'name_fa' => 'نام فارسی',
            'slug' => 'شناسه انگلیسی',
            'driver_type' => 'نوع اتصال',
            'base_url' => 'آدرس پایه',
            'site_url' => 'آدرس سایت',
        ]);

        if ($errors !== []) {
            return $this->failedValidation($errors, $request->all(), '/panel/providers/create');
        }

        $slug = Str::slug((string) $data['slug']);
        if (ProviderRepository::findBySlug($slug) !== null) {
            return $this->failedValidation(['slug' => 'این شناسه قبلاً استفاده شده است.'], $request->all(), '/panel/providers/create');
        }
        if ($data['driver_type'] !== 'mock' && (string) ($data['base_url'] ?? '') === '') {
            return $this->failedValidation(['base_url' => 'آدرس پایه برای این نوع اتصال الزامی است.'], $request->all(), '/panel/providers/create');
        }

        $extra = [];
        if (!empty($data['account_id'])) {
            $extra['account_id'] = (string) $data['account_id'];
        }

        $providerId = ProviderRepository::create([
            'name_fa' => (string) $data['name_fa'],
            'slug' => $slug,
            'driver_type' => (string) $data['driver_type'],
            'base_url' => (string) ($data['base_url'] ?? ''),
            'site_url' => (string) ($data['site_url'] ?? ''),
            'extra_config' => $extra === [] ? '' : (string) json_encode($extra, JSON_UNESCAPED_UNICODE),
            'is_active' => $request->bool('is_active') ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? 100),
        ]);

        return $this->success('سرویس‌دهنده «' . $data['name_fa'] . '» اضافه شد. حالا کلید API آن را ثبت کنید.', '/panel/providers/' . $providerId . '/edit');
    }

    public function edit(Request $request, string $id): Response
    {
        $provider = ProviderRepository::find((int) $id);
        if ($provider === null) {
            return $this->error('سرویس‌دهنده یافت نشد.', '/panel/providers');
        }
        $extra = json_decode((string) ($provider['extra_config'] ?? ''), true);

        return $this->view('panel/providers/form', [
            'pageTitle' => 'ویرایش ' . $provider['name_fa'],
            'provider' => $provider,
            'drivers' => AdapterFactory::options(),
            'accountId' => is_array($extra) ? (string) ($extra['account_id'] ?? '') : '',
            'keys' => ProviderKeyRepository::forProvider((int) $provider['id']),
            'action' => url('/panel/providers/' . $provider['id']),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $provider = ProviderRepository::find((int) $id);
        if ($provider === null) {
            return $this->error('سرویس‌دهنده یافت نشد.', '/panel/providers');
        }

        [$data, $errors] = $this->validateRequest($request, [
            'name_fa' => 'required|max:120',
            'slug' => 'required|alpha_dash|max:60',
            'driver_type' => 'required|in:' . implode(',', array_keys(AdapterFactory::options())),
            'base_url' => 'nullable|url|max:255',
            'site_url' => 'nullable|url|max:255',
            'sort_order' => 'nullable|int',
            'account_id' => 'nullable|max:120',
        ], [
            'name_fa' => 'نام فارسی',
            'slug' => 'شناسه انگلیسی',
            'driver_type' => 'نوع اتصال',
            'base_url' => 'آدرس پایه',
        ]);

        if ($errors !== []) {
            return $this->failedValidation($errors, $request->all(), '/panel/providers/' . $id . '/edit');
        }

        $slug = Str::slug((string) $data['slug']);
        $other = ProviderRepository::findBySlug($slug);
        if ($other !== null && (int) $other['id'] !== (int) $provider['id']) {
            return $this->failedValidation(['slug' => 'این شناسه قبلاً استفاده شده است.'], $request->all(), '/panel/providers/' . $id . '/edit');
        }

        $extra = [];
        if (!empty($data['account_id'])) {
            $extra['account_id'] = (string) $data['account_id'];
        }

        ProviderRepository::update((int) $provider['id'], [
            'name_fa' => (string) $data['name_fa'],
            'slug' => $slug,
            'driver_type' => (string) $data['driver_type'],
            'base_url' => (string) ($data['base_url'] ?? ''),
            'site_url' => (string) ($data['site_url'] ?? ''),
            'extra_config' => $extra === [] ? '' : (string) json_encode($extra, JSON_UNESCAPED_UNICODE),
            'is_active' => $request->bool('is_active') ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? 100),
        ]);

        return $this->success('تغییرات سرویس‌دهنده ذخیره شد.', '/panel/providers/' . $id . '/edit');
    }

    public function destroy(Request $request, string $id): Response
    {
        $provider = ProviderRepository::find((int) $id);
        if ($provider === null) {
            return $this->error('سرویس‌دهنده یافت نشد.', '/panel/providers');
        }
        ProviderRepository::delete((int) $provider['id']);
        return $this->success('سرویس‌دهنده و مدل‌های آن حذف شد.', '/panel/providers');
    }

    public function test(Request $request, string $id): Response
    {
        $result = ProviderTester::testProvider((int) $id);
        return $this->json($result);
    }

    public function storeKey(Request $request, string $id): Response
    {
        $provider = ProviderRepository::find((int) $id);
        if ($provider === null) {
            return $this->error('سرویس‌دهنده یافت نشد.', '/panel/providers');
        }

        $apiKey = trim((string) $request->input('api_key', ''));
        if ($apiKey === '' || mb_strlen($apiKey) < 8) {
            return $this->error('کلید API را وارد کنید (حداقل ۸ کاراکتر).', '/panel/providers/' . $id . '/edit');
        }

        $extra = [];
        $accountId = trim($request->string('account_id'));
        if ($accountId !== '') {
            $extra['account_id'] = $accountId;
        }

        ProviderKeyRepository::store(
            (int) $provider['id'],
            $apiKey,
            Str::limit($request->string('label', 'کلید جدید'), 60),
            $extra
        );

        return $this->success('کلید API ثبت و رمزنگاری شد.', '/panel/providers/' . $id . '/edit');
    }

    public function toggleKey(Request $request, string $id, string $keyId): Response
    {
        $key = ProviderKeyRepository::find((int) $keyId);
        if ($key === null || (int) $key['provider_id'] !== (int) $id) {
            return $this->error('کلید یافت نشد.', '/panel/providers/' . $id . '/edit');
        }

        $isActive = (int) $key['is_active'] === 1;
        ProviderKeyRepository::update((int) $key['id'], [
            'is_active' => $isActive ? 0 : 1,
            'health_status' => 'healthy',
            'cooldown_until' => null,
            'consecutive_failures' => 0,
        ]);

        return $this->success($isActive ? 'کلید غیرفعال شد.' : 'کلید فعال شد.', '/panel/providers/' . $id . '/edit');
    }

    public function resetKey(Request $request, string $id, string $keyId): Response
    {
        $key = ProviderKeyRepository::find((int) $keyId);
        if ($key === null || (int) $key['provider_id'] !== (int) $id) {
            return $this->error('کلید یافت نشد.', '/panel/providers/' . $id . '/edit');
        }

        ProviderKeyRepository::update((int) $key['id'], [
            'health_status' => 'healthy',
            'is_active' => 1,
            'cooldown_until' => null,
            'consecutive_failures' => 0,
            'last_error_code' => null,
            'last_error_message' => null,
        ]);

        return $this->success('وضعیت کلید به «سالم» بازگردانده شد.', '/panel/providers/' . $id . '/edit');
    }

    public function destroyKey(Request $request, string $id, string $keyId): Response
    {
        $key = ProviderKeyRepository::find((int) $keyId);
        if ($key === null || (int) $key['provider_id'] !== (int) $id) {
            return $this->error('کلید یافت نشد.', '/panel/providers/' . $id . '/edit');
        }
        ProviderKeyRepository::delete((int) $key['id']);
        return $this->success('کلید حذف شد.', '/panel/providers/' . $id . '/edit');
    }
}
