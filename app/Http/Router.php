<?php

declare(strict_types=1);

namespace App\Http;

/** مسیریاب سبک با پارامترهای {name} در مسیر */
final class Router
{
    /** @var list<array{methods:list<string>, pattern:string, params:list<string>, handler:array{0:class-string,1:string}, middleware:list<string>, options:array<string,mixed>, path:string}> */
    private array $routes = [];

    /**
     * @param string|list<string> $methods
     * @param array{0:class-string,1:string} $handler
     * @param list<string> $middleware
     * @param array<string, mixed> $options
     */
    public function add(string|array $methods, string $path, array $handler, array $middleware = [], array $options = []): void
    {
        $methods = array_map('strtoupper', (array) $methods);
        $params = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $matches) use (&$params): string {
            $params[] = $matches[1];
            return '([^/]+)';
        }, Request::normalizePath($path));

        $this->routes[] = [
            'methods' => $methods,
            'pattern' => '#^' . $regex . '$#u',
            'params' => $params,
            'handler' => $handler,
            'middleware' => $middleware,
            'options' => $options,
            'path' => Request::normalizePath($path),
        ];
    }

    /** @param array{0:class-string,1:string} $handler */
    public function get(string $path, array $handler, array $middleware = [], array $options = []): void
    {
        $this->add('GET', $path, $handler, $middleware, $options);
    }

    /** @param array{0:class-string,1:string} $handler */
    public function post(string $path, array $handler, array $middleware = [], array $options = []): void
    {
        $this->add('POST', $path, $handler, $middleware, $options);
    }

    /** @param array{0:class-string,1:string} $handler */
    public function put(string $path, array $handler, array $middleware = [], array $options = []): void
    {
        $this->add('PUT', $path, $handler, $middleware, $options);
    }

    /** @param array{0:class-string,1:string} $handler */
    public function delete(string $path, array $handler, array $middleware = [], array $options = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware, $options);
    }

    /**
     * @return array{handler:array{0:class-string,1:string}, params:array<string,string>, middleware:list<string>, options:array<string,mixed>}|null
     */
    public function match(string $method, string $path): ?array
    {
        $path = Request::normalizePath($path);
        foreach ($this->routes as $route) {
            if (preg_match($route['pattern'], $path, $matches) === 1) {
                if (!in_array(strtoupper($method), $route['methods'], true)) {
                    continue;
                }
                array_shift($matches);
                $params = [];
                foreach ($route['params'] as $index => $name) {
                    $params[$name] = urldecode($matches[$index] ?? '');
                }
                return [
                    'handler' => $route['handler'],
                    'params' => $params,
                    'middleware' => $route['middleware'],
                    'options' => $route['options'],
                ];
            }
        }
        return null;
    }

    /** آیا مسیر وجود دارد ولی متد آن مجاز نیست؟ */
    public function methodNotAllowed(string $method, string $path): bool
    {
        $path = Request::normalizePath($path);
        foreach ($this->routes as $route) {
            if (preg_match($route['pattern'], $path) === 1) {
                return !in_array(strtoupper($method), $route['methods'], true);
            }
        }
        return false;
    }
}
