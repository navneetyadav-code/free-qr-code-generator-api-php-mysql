<?php

declare(strict_types=1);

namespace App\Core;

use App\Http\Request;

final class Router
{
    public function __construct(private readonly array $routes)
    {
    }

    public function dispatch(): void
    {
        $request = new Request();
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as [$routeMethod, $routePath, $handler, $middlewares]) {
            if ($method !== $routeMethod) {
                continue;
            }

            $pattern = preg_replace('#\{([^}]+)\}#', '(?P<$1>[^/]+)', $routePath);
            $pattern = '#^' . rtrim($pattern, '/') . '$#';

            if (!preg_match($pattern, rtrim($path, '/'), $matches)) {
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $this->runMiddlewares($middlewares, $request);
            $this->invokeHandler($handler, $params);

            return;
        }

        http_response_code(404);
        require base_path('views/errors/404.php');
    }

    private function runMiddlewares(array $middlewares, Request $request): void
    {
        foreach ($middlewares as $middleware) {
            if ($middleware === 'auth' && !Auth::check()) {
                Session::flash('error', 'Please log in to continue.');
                redirect_to('/login');
            }

            if ($middleware === 'guest' && Auth::check()) {
                redirect_to('/dashboard');
            }

            if ($middleware === 'admin' && !Auth::isAdmin()) {
                http_response_code(403);
                require base_path('views/errors/403.php');
                exit;
            }
        }

        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !$request->wantsJson()) {
            if (!Session::validateCsrf($request->input('_token'))) {
                http_response_code(419);
                exit('CSRF token mismatch.');
            }
        }
    }

    private function invokeHandler(string $handler, array $params): void
    {
        [$controller, $action] = explode('@', $handler);
        $className = 'App\\Controllers\\' . $controller;

        if (!class_exists($className)) {
            throw new \RuntimeException('Controller not found: ' . $className);
        }

        $instance = new $className();

        if (!method_exists($instance, $action)) {
            throw new \RuntimeException('Action not found: ' . $handler);
        }

        call_user_func_array([$instance, $action], $params);
    }
}
