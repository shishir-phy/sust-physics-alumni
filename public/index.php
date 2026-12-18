<?php
declare(strict_types=1);

// Local development with `php -S`: let the built-in server serve real files (CSS, images).
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$https = (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off')
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
// The site address in config is https: send plain-http visitors there (GET only, so forms aren't lost).
if (!$https && PHP_SAPI !== 'cli-server' && str_starts_with((string) config('app.url'), 'https://')
    && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    header('Location: ' . url(ltrim(current_path(), '/')) . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), true, 301);
    exit;
}

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
// Pages can't be framed elsewhere, forms only post to this site, and no plugins or <base> tricks.
header("Content-Security-Policy: frame-ancestors 'self'; form-action 'self'; base-uri 'self'; object-src 'none'");
if ($https) {
    header('Strict-Transport-Security: max-age=31536000');
}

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
