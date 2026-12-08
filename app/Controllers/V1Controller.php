<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\ApiKeyRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\ModelRepository;
use App\Repositories\UserRepository;
use App\Services\ApiException;
use App\Services\Gateway\GatewayService;
use App\Support\Settings;

/** اندپوینت‌های استاندارد OpenAI: /v1/models و /v1/chat/completions */
final class V1Controller extends Controller
{
    private const CORS = [
        'Access-Control-Allow-Origin' => '*',
        'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
        'Access-Control-Allow-Headers' => 'Authorization, Content-Type, X-CSRF-Token',
    ];

    public function options(Request $request): Response
    {
        return new Response(204, self::CORS);
    }

    public function models(Request $request): Response
    {
        try {
            [, $keyRow] = $this->authenticate($request);
        } catch (ApiException $exception) {
            return $this->apiError($exception);
        }

        $now = gmdate('Y-m-d H:i:s', time());
        $data = [];

        foreach (CategoryRepository::all(true) as $category) {
            $data[] = [
                'id' => (string) $category['slug'],
                'object' => 'model',
                'created' => strtotime((string) $category['created_at']) ?: time(),
                'owned_by' => 'parsibit',
                'type' => 'virtual',
                'permission' => [],
            ];
        }

        $allowDirect = $this->directAccessAllowed($keyRow);
        if ($allowDirect) {
            foreach (ModelRepository::allWithProvider() as $model) {
                if ((int) $model['is_active'] !== 1 || (int) $model['is_direct'] !== 1) {
                    continue;
                }
                $data[] = [
                    'id' => (string) $model['model_code'],
                    'object' => 'model',
                    'created' => strtotime((string) ($model['created_at'] ?? $now)) ?: time(),
                    'owned_by' => (string) ($model['provider_slug'] ?? 'parsibit'),
                    'type' => 'direct',
                ];
            }
        }

        return $this->apiResponse(Response::json(['object' => 'list', 'data' => $data]));
    }

    public function chatCompletions(Request $request): Response
    {
        try {
            [$user, $keyRow] = $this->authenticate($request);
        } catch (ApiException $exception) {
            return $this->apiError($exception);
        }

        $payload = $request->json();
        if ($payload === null) {
            return $this->apiError(ApiException::invalid('بدنه درخواست باید JSON معتبر باشد.'));
        }

        $gateway = new GatewayService();
        $response = $gateway->handle($payload, [
            'user' => $user,
            'api_key_id' => (int) $keyRow['id'],
            'source' => 'api',
            'ip' => $request->ip(),
            'allow_direct' => $this->directAccessAllowed($keyRow),
        ]);

        return $this->apiResponse($response);
    }

    /**
     * @return array{0:array<string,mixed>, 1:array<string,mixed>}
     * @throws ApiException
     */
    private function authenticate(Request $request): array
    {
        $token = $request->bearerToken();
        if ($token === null || trim($token) === '') {
            throw ApiException::unauthorized(
                'کلید API ارسال نشده است. هدر Authorization: Bearer YOUR_API_KEY را اضافه کنید.'
            );
        }

        $keyRow = ApiKeyRepository::findByToken(trim($token));
        if ($keyRow === null) {
            throw ApiException::unauthorized('کلید API نامعتبر یا غیرفعال است.');
        }

        $user = UserRepository::find((int) $keyRow['user_id']);
        if ($user === null) {
            throw new ApiException('کاربر مربوط به این کلید یافت نشد.', 401, 'authentication_error');
        }
        if ((int) $user['is_active'] !== 1) {
            throw new ApiException('حساب کاربری غیرفعال شده است.', 403, 'permission_error');
        }

        ApiKeyRepository::touch((int) $keyRow['id']);

        return [$user, $keyRow];
    }

    private function directAccessAllowed(array $keyRow): bool
    {
        $user = UserRepository::find((int) $keyRow['user_id']);
        if ($user !== null && ($user['role'] ?? 'user') === 'admin') {
            return true;
        }
        return Settings::bool('allow_direct_model_access', false);
    }

    private function apiError(ApiException $exception): Response
    {
        return $this->apiResponse(Response::json([
            'error' => [
                'message' => $exception->getMessage(),
                'type' => $exception->errorType,
                'code' => $exception->errorCode,
                'param' => null,
            ],
        ], $exception->status));
    }

    private function apiResponse(Response $response): Response
    {
        foreach (self::CORS as $name => $value) {
            $response->withHeader($name, $value);
        }
        return $response;
    }
}
