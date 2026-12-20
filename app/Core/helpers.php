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

/**
 * A person's name that opens their profile card in a popup (see app.js). Plain text when there's no account.
 * Without JavaScript the link goes to the directory page (or the admin page for admins).
 */
function member_link(int|string|null $userId, ?string $name, string $class = ''): string
{
    $name = (string) $name;
    $id = (int) $userId;
    if ($id <= 0) {
        return e($name);
    }
    $href = url((is_admin() ? '/admin/members/' : '/directory/') . $id);
    return '<a href="' . e($href) . '" class="member-link' . ($class !== '' ? ' ' . e($class) : '') . '" data-member="' . $id . '">' . e($name) . '</a>';
}

/** A php.ini size such as "8M" or "1G" in bytes (0 = no limit / unknown). */
function ini_bytes(string $value): int
{
    $value = trim($value);
    if ($value === '' || !preg_match('/^(\d+)\s*([kmg]?)/i', $value, $m)) {
        return 0;
    }
    return (int) $m[1] * match (strtolower($m[2])) { 'g' => 1073741824, 'm' => 1048576, 'k' => 1024, default => 1 };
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

/**
 * Inline line icon (24px grid, 2px stroke, follows text colour). Unknown names return ''.
 * Decorative by default; pass a label for icons that stand alone.
 */
function icon(string $name, int $size = 18, string $class = '', string $label = ''): string
{
    static $paths = [
        'home'      => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/>',
        'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'users'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.3c2.1.7 3.5 2.8 3.5 5.7"/>',
        'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'news'      => '<path d="M4 5h13v14a2 2 0 0 0 2 2H6a2 2 0 0 1-2-2Z"/><path d="M17 9h3v10a2 2 0 0 1-2 2"/><path d="M8 9h5M8 13h5M8 17h3"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
        'directory' => '<rect x="5" y="3" width="15" height="18" rx="2"/><circle cx="12.5" cy="10" r="2.5"/><path d="M8.5 17c.6-2 2.2-3 4-3s3.4 1 4 3M3 7h3M3 12h3M3 17h3"/>',
        'message'   => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/><path d="M8.5 12h.01M12 12h.01M15.5 12h.01"/>',
        'heart'     => '<path d="M12 20s-7.5-4.4-9-9.3C2 7.4 4.2 4.5 7.3 4.5c2 0 3.6 1.1 4.7 2.8 1.1-1.7 2.7-2.8 4.7-2.8 3.1 0 5.3 2.9 4.3 6.2C19.5 15.6 12 20 12 20Z"/>',
        'bell'      => '<path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9Z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'user-plus' => '<circle cx="10" cy="8" r="4"/><path d="M2.5 21c0-4 3.4-7 7.5-7 1.6 0 3 .4 4.2 1.1M19 14v6M16 17h6"/>',
        'user-check'=> '<circle cx="10" cy="8" r="4"/><path d="M2.5 21c0-4 3.4-7 7.5-7 1.6 0 3 .4 4.2 1.1M15.5 18l2 2 4-4"/>',
        'edit'      => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16Z"/><path d="M13.5 6.5l4 4"/>',
        'card'      => '<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19M6.5 15h4"/>',
        'lock'      => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'shield'    => '<path d="M12 3l8 3v6c0 4.5-3.4 8.2-8 9-4.6-.8-8-4.5-8-9V6Z"/><path d="M9 12l2 2 4-4"/>',
        'login'     => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l5-5-5-5M15 12H3"/>',
        'logout'    => '<path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon'      => '<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5Z"/>',
        'monitor'   => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'map-pin'   => '<path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'globe'     => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3Z"/>',
        'graduation'=> '<path d="M2 9l10-5 10 5-10 5Z"/><path d="M6 11v5c2 2 10 2 12 0v-5M22 9v6"/>',
        'layers'    => '<path d="M12 3l9 5-9 5-9-5Z"/><path d="M3 13l9 5 9-5"/>',
        'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'bank'      => '<path d="M3 10l9-6 9 6M5 10v8M10 10v8M14 10v8M19 10v8M3 21h18"/>',
        'award'     => '<circle cx="12" cy="8" r="5"/><path d="M8.5 12.5L7 21l5-3 5 3-1.5-8.5"/>',
        'image'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
        'settings'  => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        'file-pdf'  => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8Z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
        'download'  => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
        'paperclip' => '<path d="M21 11.5l-8.6 8.6a5 5 0 0 1-7.1-7.1l8.6-8.6a3.3 3.3 0 0 1 4.7 4.7l-8.6 8.6a1.7 1.7 0 0 1-2.4-2.4l7.9-7.9"/>',
        'external'  => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
    ];
    if (!isset($paths[$name])) {
        return '';
    }
    $aria = $label !== '' ? ' role="img" aria-label="' . e($label) . '"' : ' aria-hidden="true"';
    return '<svg class="icon' . ($class !== '' ? ' ' . e($class) : '') . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"' . $aria . '>' . $paths[$name] . '</svg>';
}
