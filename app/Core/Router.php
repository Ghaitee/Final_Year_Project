<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: callable|array, path: string}> */
    private array $routes = [];

    public function get(string $path, callable|array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function put(string $path, callable|array $handler): void
    {
        $this->add('PUT', $path, $handler);
    }

    public function patch(string $path, callable|array $handler): void
    {
        $this->add('PATCH', $path, $handler);
    }

    public function delete(string $path, callable|array $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    /**
     * @param string[] $methods
     */
    public function match(array $methods, string $path, callable|array $handler): void
    {
        foreach ($methods as $method) {
            $this->add(strtoupper($method), $path, $handler);
        }
    }

    public function dispatch(): void
    {
        $method = Request::method();
        $path = Request::path();
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['pattern'], $path, $matches) !== 1) {
                continue;
            }

            $allowedMethods[] = $route['method'];

            if ($route['method'] !== $method) {
                continue;
            }

            $params = array_filter(
                $matches,
                static fn (string|int $key): bool => is_string($key),
                ARRAY_FILTER_USE_KEY
            );
            $params = array_map('rawurldecode', $params);

            $handler = $route['handler'];

            if (is_array($handler) && is_string($handler[0])) {
                $controller = new $handler[0]();
                $action = $handler[1];
                $controller->{$action}(...array_values($params));
            } else {
                $handler(...array_values($params));
            }

            return;
        }

        $allowedMethods = array_values(array_unique($allowedMethods));

        if ($allowedMethods !== [] && !in_array($method, $allowedMethods, true)) {
            header('Allow: ' . implode(', ', $allowedMethods));

            if (Request::isApi()) {
                Response::error('METHOD_NOT_ALLOWED', 'This HTTP method is not allowed for this endpoint.', 405);
            }
        }

        if (Request::isApi()) {
            Response::error('NOT_FOUND', 'The requested API endpoint was not found.', 404);
        }

        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found'], 'app');
        exit;
    }

    private function add(string $method, string $path, callable|array $handler): void
    {
        $segments = explode('/', trim($path, '/'));
        $patternParts = [];

        foreach ($segments as $segment) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $segment, $matches) === 1) {
                $patternParts[] = '(?P<' . $matches[1] . '>[^/]+)';
            } else {
                $patternParts[] = preg_quote($segment, '#');
            }
        }

        $pattern = '#^/' . implode('/', $patternParts) . '$#';

        if ($path === '/') {
            $pattern = '#^/$#';
        }

        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'handler' => $handler,
            'path' => $path,
        ];
    }
}
