<?php

declare(strict_types=1);

namespace App\Http;

use App\Support\Auth;
use App\Support\Config;
use App\Support\Csrf;
use App\Support\Session;
use App\Support\View;
use Throwable;

/** هسته اپلیکیشن: مسیریابی، میان‌افزارها، خطاها و پاسخ‌ها */
final class Kernel
{
    private Router $router;

    private function __construct(Router $router)
    {
        $this->router = $router;
    }

    public static function boot(): self
    {
        $router = new Router();
        $routes = require BASE_PATH . '/routes/web.php';
        if (is_callable($routes)) {
            $routes($router);
        }
        return new self($router);
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function handle(Request $request): Response
    {
        $route = $this->router->match($request->method, $request->path);

        if ($route === null) {
            $status = $this->router->methodNotAllowed($request->method, $request->path) ? 405 : 404;
            return $this->errorResponse($request, $status, '');
        }

        if (!($route['options']['stateless'] ?? false)) {
            Session::start();
        }

        try {
            foreach ($route['middleware'] as $middleware) {
                $this->runMiddleware($middleware, $request);
            }

            [$controllerClass, $method] = $route['handler'];
            if (!class_exists($controllerClass)) {
                throw new HttpException(500, 'کنترلر یافت نشد: ' . $controllerClass);
            }
            $controller = new $controllerClass();
            $result = $controller->{$method}($request, ...array_values($route['params']));

            return $this->normalizeResponse($result);
        } catch (HttpException $exception) {
            return $this->errorResponse($request, $exception->status, $exception->getMessage());
        } catch (Throwable $exception) {
            $this->logException($exception);
            $message = Config::get('app.debug') ? $exception->getMessage() : '';
            return $this->errorResponse($request, 500, $message);
        }
    }

    private function runMiddleware(string $middleware, Request $request): void
    {
        switch ($middleware) {
            case 'auth':
                if (!Auth::check()) {
                    if ($request->wantsJson()) {
                        throw new HttpException(401, 'برای دسترسی باید وارد شوید.');
                    }
                    $next = $request->path . ($request->query !== [] ? '?' . http_build_query($request->query) : '');
                    $target = $next === '/' ? '' : '?next=' . urlencode($next);
                    throw new HttpException(302, '');
                }
                break;

            case 'guest':
                if (Auth::check()) {
                    throw new HttpException(302, '');
                }
                break;

            case 'admin':
                if (!Auth::check()) {
                    throw new HttpException(401, 'برای دسترسی باید وارد شوید.');
                }
                if (!Auth::isAdmin()) {
                    throw new HttpException(403, 'این بخش فقط برای مدیران سیستم است.');
                }
                break;

            case 'csrf':
                if (in_array($request->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !Csrf::verifyRequest($request)) {
                    throw new HttpException(419, 'اعتبار فرم منقضی شده است. صفحه را دوباره بارگذاری کنید.');
                }
                break;
        }
    }

    private function normalizeResponse(mixed $result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }
        if (is_string($result)) {
            return Response::html($result);
        }
        if (is_array($result)) {
            return Response::json($result);
        }
        throw new HttpException(500, 'پاسخ کنترلر نامعتبر است.');
    }

    private function errorResponse(Request $request, int $status, string $message): Response
    {
        $message = $message !== '' ? $message : HttpException::defaultMessage($status);
        $isApi = str_starts_with($request->path, '/v1') || str_starts_with($request->path, '/api/v1');

        if ($status === 302) {
            $next = $request->string('next');
            $target = $request->path;
            if (Auth::check()) {
                return Response::redirect(url('/panel'));
            }
            $login = url('/login');
            if ($next !== '' && str_starts_with($next, '/')) {
                $login .= '?next=' . urlencode($next);
            } elseif ($target !== '/login' && $target !== '/register') {
                $login .= '?next=' . urlencode($target);
            }
            return Response::redirect($login);
        }

        if ($isApi || $request->wantsJson()) {
            $payload = [
                'error' => [
                    'message' => $message,
                    'type' => $status >= 500 ? 'server_error' : 'invalid_request_error',
                    'code' => $status,
                ],
            ];
            return Response::json($payload, $status);
        }

        $view = is_file(BASE_PATH . '/app/views/errors/' . $status . '.php') ? 'errors/' . $status : 'errors/generic';
        $html = View::render($view, [
            'status' => $status,
            'message' => $message,
            'pageTitle' => 'خطای ' . fa_digits((string) $status),
        ], 'layouts/site');
        return Response::html($html, $status);
    }

    private function logException(Throwable $exception): void
    {
        $line = sprintf(
            "[%s] %s: %s in %s:%d\n%s\n",
            gmdate('Y-m-d H:i:s'),
            $exception::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );
        @file_put_contents(
            BASE_PATH . '/storage/logs/app-' . gmdate('Y-m-d') . '.log',
            $line,
            FILE_APPEND | LOCK_EX
        );
    }
}
