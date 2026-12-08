<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\ApiKeyRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\LogRepository;
use App\Services\QuotaService;
use App\Support\Config;
use App\Support\Session;
use App\Support\Url;

/** صفحه API کاربر: توکن‌ها، مستندات کوتاه و مصرف */
final class ApiTokenController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $tokens = ApiKeyRepository::forUser((int) $user['id']);

        $newToken = Session::pull('new_api_token');

        return $this->view('panel/api', [
            'pageTitle' => 'API من',
            'tokens' => $tokens,
            'newToken' => is_string($newToken) ? $newToken : null,
            'categories' => CategoryRepository::publicWithModels(true),
            'baseUrl' => Url::absolute('/v1'),
            'apiLimit' => QuotaService::limitFor($user, QuotaService::KIND_API),
            'apiUsed' => QuotaService::usedFor($user, QuotaService::KIND_API),
            'recentLogs' => LogRepository::paginate(['user_id' => (int) $user['id'], 'source' => 'api'], 1, 5)['items'],
            'maxTokens' => Config::get('settings.defaults.max_output_tokens', '2048'),
        ]);
    }

    public function store(Request $request): Response
    {
        $user = $this->user();
        if (ApiKeyRepository::activeCount((int) $user['id']) >= 5) {
            return $this->error('حداکثر ۵ کلید فعال برای هر کاربر مجاز است.', '/panel/api');
        }

        $name = $request->string('name', 'کلید جدید');
        $created = ApiKeyRepository::create((int) $user['id'], mb_substr($name !== '' ? $name : 'کلید جدید', 0, 60));
        Session::put('new_api_token', $created['token']);

        return $this->success('کلید API جدید ساخته شد. متن کلید را همین حالا کپی کنید؛ بعداً نمایش داده نمی‌شود.', '/panel/api');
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
