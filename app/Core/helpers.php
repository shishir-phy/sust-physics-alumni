<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;

/** Read a config value with dot notation, e.g. config('db.host'). */
function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['__config'] ?? [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Escape for HTML output. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an absolute URL for a site path. */
function url(string $path = '/'): string
{
    return rtrim((string) config('app.url'), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? (string) filemtime($file) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function redirect(string $path): never
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function view(string $template, array $data = [], string $layout = 'layouts/main'): void
{
    App\Core\View::render($template, $data, $layout);
}

function flash(string $type, string $message): void
{
    Session::flash($type, $message);
}

function old(string $key, string $default = ''): string
{
    $old = Session::get('_old', []);
    return e($old[$key] ?? $default);
}

function errors(): array
{
    return Session::get('_errors', []);
}

function field_error(string $key): string
{
    $errs = errors();
    return isset($errs[$key]) ? '<div class="field-error">' . e($errs[$key]) . '</div>' : '';
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function auth(): ?array
{
    return Auth::user();
}

function is_admin(): bool
{
    return Auth::hasRole('admin');
}

function input(string $key, mixed $default = null): mixed
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function current_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = rtrim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base)) ?: '/';
    }
    return '/' . trim($path, '/');
}

function nav_active(string $prefix): string
{
    $p = current_path();
    $match = $prefix === '/' ? $p === '/' : str_starts_with($p, $prefix);
    return $match ? ' class="active"' : '';
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function format_date(?string $date, string $format = 'j M Y'): string
{
    return $date ? date($format, strtotime($date)) : '';
}

function abort(int $code = 404, string $message = ''): never
{
    http_response_code($code);
    view('errors/error', ['code' => $code, 'message' => $message, 'title' => (string) $code]);
    exit;
}

/** Approved member with a valid subscription (or an admin). */
function is_member(): bool
{
    return App\Core\Membership::hasMemberAccess(auth());
}

/** EC member or admin: may post news and events and approve jobs. */
function can_manage(): bool
{
    return App\Core\Membership::canManageContent(auth());
}

function money(float|int|string $amount): string
{
    return number_format((float) $amount, 0) . ' BDT';
}

/** Make a URL slug, unique in $table. */
function make_slug(string $title, string $table, ?int $ignoreId = null): string
{
    $base = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $title), '-'));
    $base = substr($base !== '' ? $base : 'item', 0, 180);
    $slug = $base;
    for ($i = 2; ; $i++) {
        $exists = App\Core\DB::value(
            "SELECT COUNT(*) FROM `$table` WHERE slug = ?" . ($ignoreId ? ' AND id <> ?' : ''),
            $ignoreId ? [$slug, $ignoreId] : [$slug]
        );
        if (!$exists) {
            return $slug;
        }
        $slug = $base . '-' . $i;
    }
}

/**
 * Turn plain text into safe HTML: paragraphs, line breaks, and clickable links.
 * Used for news, event and job descriptions so editors don't need to write HTML.
 */
function format_text(?string $text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", trim((string) $text));
    if ($text === '') {
        return '';
    }
    $html = '';
    foreach (preg_split("/\n{2,}/", $text) as $para) {
        $p = e($para);
        $p = preg_replace('~(https?://[^\s<]+[^\s<.,;:!?)\]])~i', '<a href="$1" rel="noopener nofollow" target="_blank">$1</a>', $p);
        $p = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $p);
        $html .= '<p>' . nl2br($p, false) . "</p>\n";
    }
    return $html;
}

/** Pagination numbers for a query. */
function paginate(int $total, int $perPage = 20): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'limit' => $perPage, 'total' => $total];
}

/** Current URL with some query parameters replaced. */
function query_url(array $replace): string
{
    $q = array_merge($_GET, $replace);
    $q = array_filter($q, fn ($v) => $v !== null && $v !== '');
    return url(current_path()) . ($q ? '?' . http_build_query($q) : '');
}

/** Safe Markdown to HTML (events, news). */
function markdown(?string $text): string
{
    return App\Core\Markdown::toHtml($text);
}

/**
 * Write one CSV row with cells that start with = + - @ (or tab/CR) prefixed by a
 * quote, so spreadsheet apps don't run text typed by members as a formula.
 */
function csv_row($handle, array $cells): void
{
    foreach ($cells as &$c) {
        if (is_string($c) && $c !== '' && strpbrk($c[0], "=+-@\t\r") !== false && !is_numeric($c)) {
            $c = "'" . $c;
        }
    }
    fputcsv($handle, $cells);
}

/**
 * The SUST university emblem shown beside the association logo, if one has been uploaded as
 * public/assets/img/sust-emblem.svg (or .png). Returns its URL, or null so layouts skip it.
 * $png: emails need a PNG.
 */
function brand_emblem(bool $png = false): ?string
{
    foreach ($png ? ['png'] : ['svg', 'png'] as $ext) {
        $file = BASE_PATH . '/public/assets/img/sust-emblem.' . $ext;
        if (is_file($file)) {
            return asset('img/sust-emblem.' . $ext);
        }
    }
    return null;
}

/** "just now", "5 min ago", "3 h ago", "yesterday", "12 Dec", "12 Dec 2025". */
function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' min ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' h ago';
    }
    if ($diff < 172800) {
        return 'yesterday';
    }
    return date($ts > strtotime('-300 days') ? 'j M' : 'j M Y', $ts);
}
