<?php
declare(strict_types=1);

// Local development with `php -S`: let the built-in server serve real files (CSS, images).
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require dirname(__DIR__) . '/app/bootstrap.php';

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

$router = new App\Core\Router();
require APP_PATH . '/routes.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', current_path());
} catch (Throwable $ex) {
    error_log((string) $ex);
    if (config('app.env') === 'development') {
        http_response_code(500);
        echo '<pre>' . e((string) $ex) . '</pre>';
        exit;
    }
    abort(500, 'Something went wrong on our side. Please try again in a moment.');
}
