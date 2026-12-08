<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\CategoryRepository;
use App\Repositories\LogRepository;
use App\Services\Gateway\GatewayService;
use App\Services\QuotaService;

/** صفحه چت کاربران + اندپوینت استریم چت */
final class ChatController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $categories = array_values(array_filter(
            CategoryRepository::publicWithModels(true),
            static fn (array $category): bool => ($category['models'] ?? []) !== []
        ));

        return $this->view('panel/chat', [
            'pageTitle' => 'چت هوش مصنوعی',
            'categories' => $categories,
            'chatRemaining' => QuotaService::remainingFor($user, QuotaService::KIND_CHAT),
            'chatLimit' => QuotaService::limitFor($user, QuotaService::KIND_CHAT),
            'recentLogs' => LogRepository::recentForUser((int) $user['id'], 4),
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
