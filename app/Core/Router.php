<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, handler:array, middleware:array}> */
    private array $routes = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $pattern = preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[^/]+)', '/' . trim($path, '/'));
        $this->routes[] = [
            'method'     => $method,
            'pattern'    => '#^' . $pattern . '$#',
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim($path, '/');
        $allowed = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $m)) {
                continue;
            }
            $allowed = true;
            if ($route['method'] !== $method) {
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

            if ($method === 'POST') {
                self::rejectOversizedPost();
                Csrf::verify();
            }
            foreach ($route['middleware'] as $mw) {
                Middleware::handle($mw);
            }

            [$class, $action] = $route['handler'];
            (new $class())->$action(...array_values($params));
            return;
        }
        abort($allowed ? 405 : 404);
    }

    /**
     * When a form (with its files) is bigger than the server's post_max_size, PHP drops the whole
     * request body, which would otherwise show up as a confusing "session expired" error.
     */
    private static function rejectOversizedPost(): void
    {
        $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        $max = ini_bytes((string) ini_get('post_max_size'));
        if ($_POST || $_FILES || $max <= 0 || $len <= $max) {
            return;
        }
        $msg = 'The files you picked are too large to send together (the server accepts up to '
            . round($max / 1048576) . ' MB at once). Please choose fewer or smaller files and try again.';
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $host = parse_url($ref, PHP_URL_HOST);
        if ($ref !== '' && $host === parse_url((string) config('app.url'), PHP_URL_HOST)) {
            flash('error', $msg);
            $path = (string) (parse_url($ref, PHP_URL_PATH) ?? '/');
            $base = rtrim((string) (parse_url((string) config('app.url'), PHP_URL_PATH) ?? ''), '/');
            if ($base !== '' && str_starts_with($path, $base)) {
                $path = substr($path, strlen($base)) ?: '/';
            }
            $q = parse_url($ref, PHP_URL_QUERY);
            redirect($path . ($q ? '?' . $q : ''));
        }
        abort(413, $msg);
    }
}
