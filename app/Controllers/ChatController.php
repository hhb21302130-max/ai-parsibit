<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\CategoryRepository;
use App\Repositories\ModelRepository;
use App\Services\Gateway\GatewayService;
use App\Services\QuotaService;
use App\Support\QuotaInfo;

/** صفحه چت کاربران + اندپوینت استریم چت */
final class ChatController extends Controller
{
    public function index(Request $request): Response
    {
        $categories = array_values(array_filter(
            CategoryRepository::publicWithModels(true),
            static fn (array $category): bool => ($category['models'] ?? []) !== []
        ));

        $allowDirect = setting('allow_direct_model_access', '0') === '1' || $this->isAdmin();
        $directModels = [];
        $modelQuotas = [];

        if ($allowDirect) {
            foreach (ModelRepository::allWithProvider() as $model) {
                if ((int) ($model['is_active'] ?? 0) !== 1
                    || (int) ($model['is_direct'] ?? 0) !== 1
                    || (int) ($model['provider_active'] ?? 1) !== 1) {
                    continue;
                }

                $quota = QuotaInfo::forModel($model);
                $model['quota'] = $quota;
                $directModels[] = $model;
                $modelQuotas[(string) $model['model_code']] = [
                    'messages_label' => (string) $quota['messages_label'],
                    'reset_label' => (string) $quota['reset_label'],
                ];
            }
        }

        return $this->view('panel/chat', [
            'pageTitle' => 'چت هوش مصنوعی',
            'categories' => $categories,
            'directModels' => $directModels,
            'modelQuotas' => $modelQuotas,
        ]);
    }

    public function send(Request $request): Response
    {
        $payload = $request->json() ?? [];
        $messages = $payload['messages'] ?? [];
        $model = trim((string) ($payload['model'] ?? ''));

        if ($model === '' || !is_array($messages) || $messages === []) {
            return $this->json([
                'error' => ['message' => 'مدل و پیام‌ها الزامی هستند.', 'type' => 'invalid_request_error'],
            ], 400);
        }

        $gateway = new GatewayService();

        return $gateway->handle([
            'model' => $model,
            'messages' => $messages,
            'stream' => (bool) ($payload['stream'] ?? true),
            'temperature' => $payload['temperature'] ?? null,
            'max_tokens' => $payload['max_tokens'] ?? null,
        ], [
            'user' => $this->user(),
            'source' => 'chat',
            'ip' => $request->ip(),
            'allow_direct' => setting('allow_direct_model_access', '0') === '1' || $this->isAdmin(),
        ]);
    }
}
