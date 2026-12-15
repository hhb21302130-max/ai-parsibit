<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\ApiKeyRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\LogRepository;
use App\Repositories\ModelRepository;
use App\Services\QuotaService;
use App\Support\Settings;
use App\Support\Url;

/** صفحه API کاربر: توکن‌ها، مستندات کوتاه و مصرف */
final class ApiTokenController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $tokens = ApiKeyRepository::forUser((int) $user['id']);
        foreach ($tokens as &$token) {
            $token['plain_token'] = ApiKeyRepository::plainToken($token);
        }
        unset($token);

        $directModels = array_values(array_filter(
            ModelRepository::allWithProvider(),
            static fn (array $model): bool => (int) $model['is_active'] === 1 && (int) $model['is_direct'] === 1
        ));

        return $this->view('panel/api', [
            'pageTitle' => 'API من',
            'tokens' => $tokens,
            'categories' => CategoryRepository::publicWithModels(true),
            'baseUrl' => Url::absolute('/v1'),
            'apiLimit' => QuotaService::limitFor($user, QuotaService::KIND_API),
            'apiUsed' => QuotaService::usedFor($user, QuotaService::KIND_API),
            'recentLogs' => LogRepository::paginate(['user_id' => (int) $user['id'], 'source' => 'api'], 1, 5)['items'],
            'maxTokens' => Settings::int('max_output_tokens', 2048),
            'maxInput' => Settings::int('max_input_chars', 8000),
            'allowDirect' => Settings::bool('allow_direct_model_access', false),
            'directModels' => $directModels,
        ]);
    }

    public function store(Request $request): Response
    {
        $user = $this->user();
        if (ApiKeyRepository::activeCount((int) $user['id']) >= 5) {
            return $this->error('حداکثر ۵ کلید فعال برای هر کاربر مجاز است.', '/panel/api');
        }

        $name = $request->string('name', 'کلید جدید');
        ApiKeyRepository::create((int) $user['id'], mb_substr($name !== '' ? $name : 'کلید جدید', 0, 60));

        return $this->success('کلید API ساخته شد. هر زمان خواستی می‌توانی از همین صفحه نمایشش بدهی یا کپی کنی.', '/panel/api');
    }

    public function revoke(Request $request, string $id): Response
    {
        $user = $this->user();
        $token = ApiKeyRepository::find((int) $id);
        if ($token === null || (int) $token['user_id'] !== (int) $user['id']) {
            return $this->error('کلید یافت نشد.', '/panel/api');
        }

        ApiKeyRepository::revoke((int) $id, (int) $user['id']);
        return $this->success('کلید API غیرفعال شد.', '/panel/api');
    }
}
