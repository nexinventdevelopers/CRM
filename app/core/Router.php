<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Tiny router.
 *   $router->get('/contacts/{id}', [ContactController::class, 'show']);
 *   $router->post('/login', [AuthController::class, 'login'], ['guest' => true]);
 *   $router->get('/users', [UserController::class, 'index'], ['role' => 'admin']);
 * Routes require login unless marked 'guest'. Every POST is CSRF-checked.
 */
final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $options = []): void
    {
        $this->add('GET', $path, $handler, $options);
    }

    public function post(string $path, array $handler, array $options = []): void
    {
        $this->add('POST', $path, $handler, $options);
    }

    private function add(string $method, string $path, array $handler, array $options): void
    {
        $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', rtrim($path, '/') ?: '/') . '$#';
        $this->routes[] = compact('method', 'pattern', 'handler', 'options');
    }

    public function dispatch(string $method, string $path): void
    {
        $path = rtrim($path, '/') ?: '/';
        $allowed = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $m)) {
                continue;
            }
            $allowed = true;
            if ($route['method'] !== $method) {
                continue;
            }

            $opts = $route['options'];
            if ($method === 'POST') {
                Csrf::verify();
            }
            if (!empty($opts['guest'])) {
                if (Auth::check() && empty($opts['any'])) {
                    redirect('/');
                }
            } elseif (!Auth::check()) {
                if (wants_json()) {
                    throw new HttpException(401, 'Please sign in again.');
                }
                Session::put('intended', $_SERVER['REQUEST_URI'] ?? null);
                redirect('/login');
            }
            if (($opts['role'] ?? null) === 'admin' && !Auth::isAdmin()) {
                throw new HttpException(403);
            }

            $params = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
            [$class, $action] = $route['handler'];
            (new $class())->$action(...array_values($params));
            return;
        }

        throw new HttpException($allowed ? 405 : 404, $allowed ? 'Method not allowed.' : '');
    }
}
