<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, params:array, handler:mixed, middleware:array}> */
    private array $routes = [];
    private array $groupMiddleware = [];
    private string $groupPrefix = '';

    public function group(string $prefix, array $middleware, callable $callback): void
    {
        $prevPrefix = $this->groupPrefix;
        $prevMw = $this->groupMiddleware;
        $this->groupPrefix = $prevPrefix . rtrim($prefix, '/');
        $this->groupMiddleware = array_merge($prevMw, $middleware);
        $callback($this);
        $this->groupPrefix = $prevPrefix;
        $this->groupMiddleware = $prevMw;
    }

    public function get(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, mixed $handler, array $middleware): void
    {
        $full = $this->groupPrefix . ($path === '/' ? '' : '/' . ltrim($path, '/'));
        $full = $full === '' ? '/' : rtrim($full, '/');

        $params = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function ($m) use (&$params) {
            $params[] = $m[1];
            return '([^/]+)';
        }, $full);

        $this->routes[] = [
            'method'     => $method,
            'pattern'    => $full,
            'regex'      => '#^' . $regex . '$#',
            'params'     => $params,
            'handler'    => $handler,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];
    }

    public function dispatch(Request $request): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method) {
                continue;
            }
            if (!preg_match($route['regex'], $request->path, $matches)) {
                continue;
            }
            array_shift($matches);
            foreach ($route['params'] as $i => $name) {
                $request->params[$name] = urldecode($matches[$i] ?? '');
            }

            foreach ($route['middleware'] as $mw) {
                $this->runMiddleware($mw, $request);
            }

            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $action] = $handler;
                $controller = new $class();
                $controller->{$action}($request);
                return;
            }
            if (is_callable($handler)) {
                $handler($request);
                return;
            }
        }

        Response::abort(404, "Route [{$request->method} {$request->path}] not found.");
    }

    private function runMiddleware(string $mw, Request $request): void
    {
        if (str_contains($mw, ':')) {
            [$class, $arg] = explode(':', $mw, 2);
            (new $class())->handle($request, $arg);
        } else {
            (new $mw())->handle($request);
        }
    }
}
