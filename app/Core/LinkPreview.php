<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Builds a preview card (title, description, picture) for a link in a feed post.
 *
 * Fetching a URL that a member typed is risky on a server, so this:
 *  - only allows http/https on ports 80/443, no user:password@ in the URL;
 *  - resolves the host itself and refuses private, loopback, link-local and reserved
 *    addresses, then pins curl to the checked address (no DNS rebinding);
 *  - follows at most 3 redirects, checking each one the same way;
 *  - stops after a few seconds and a size cap, and never runs anything it downloads.
 * The picture is downloaded the same way and re-encoded with GD into public/uploads/feed.
 * Any failure just means "no preview"; the post still saves.
 */
final class LinkPreview
{
    private const MAX_HTML = 1048576;   // 1 MB
    private const MAX_IMAGE = 3145728;  // 3 MB
    private const TIMEOUT = 5;
    private const MAX_REDIRECTS = 3;

    /** First http(s) link in a text, or null. */
    public static function firstUrl(?string $text): ?string
    {
        if ($text && preg_match('~https?://[^\s<>"\']+[^\s<>"\'.,;:!?)\]]~i', $text, $m)) {
            return mb_substr($m[0], 0, 2000);
        }
        return null;
    }

    /** @return array{url:string,title:?string,description:?string,image:?string,site:?string}|null */
    public static function build(string $url): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        try {
            [$html, $finalUrl, $type] = self::fetch($url, self::MAX_HTML);
        } catch (\RuntimeException) {
            return null;
        }
        if (!str_contains(strtolower($type), 'html')) {
            return null;
        }
        $meta = self::parse($html, $finalUrl);
        if (!$meta['title'] && !$meta['description']) {
            return null;
        }
        $image = null;
        if ($meta['image']) {
            try {
                [$bytes] = self::fetch($meta['image'], self::MAX_IMAGE);
                $image = Upload::imageFromString($bytes, 'feed', 1200)[0];
            } catch (\RuntimeException) {
                $image = null;
            }
        }
        return [
            'url'         => $url,
            'title'       => $meta['title'] ? mb_substr($meta['title'], 0, 300) : null,
            'description' => $meta['description'] ? mb_substr($meta['description'], 0, 500) : null,
            'image'       => $image,
            'site'        => mb_substr($meta['site'] ?: (string) parse_url($finalUrl, PHP_URL_HOST), 0, 120),
        ];
    }

    /** Read Open Graph / Twitter / plain HTML tags. Public for tests. */
    public static function parse(string $html, string $baseUrl): array
    {
        $out = ['title' => null, 'description' => null, 'image' => null, 'site' => null];
        if (trim($html) === '') {
            return $out;
        }
        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        // Tell libxml the text is UTF-8 unless the page says otherwise.
        $doc->loadHTML('<?xml encoding="UTF-8">' . substr($html, 0, self::MAX_HTML), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $meta = [];
        foreach ($doc->getElementsByTagName('meta') as $m) {
            $key = strtolower(trim($m->getAttribute('property') ?: $m->getAttribute('name')));
            $val = trim($m->getAttribute('content'));
            if ($key !== '' && $val !== '' && !isset($meta[$key])) {
                $meta[$key] = $val;
            }
        }
        $title = $meta['og:title'] ?? $meta['twitter:title'] ?? null;
        if (!$title && ($t = $doc->getElementsByTagName('title')->item(0))) {
            $title = $t->textContent;
        }
        $clean = static fn (?string $s): ?string => $s === null ? null : (trim(preg_replace('/\s+/u', ' ', html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?: null);
        $out['title'] = $clean($title);
        $out['description'] = $clean($meta['og:description'] ?? $meta['twitter:description'] ?? $meta['description'] ?? null);
        $out['site'] = $clean($meta['og:site_name'] ?? null);
        $img = $meta['og:image:secure_url'] ?? $meta['og:image'] ?? $meta['twitter:image'] ?? $meta['twitter:image:src'] ?? null;
        $out['image'] = $img ? self::absolute($img, $baseUrl) : null;
        return $out;
    }

    /** Is this URL something we may fetch? Returns [scheme, host, port, ip] or throws. Public for tests. */
    public static function check(string $url): array
    {
        $p = parse_url($url);
        $scheme = strtolower($p['scheme'] ?? '');
        $host = strtolower($p['host'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || isset($p['user']) || isset($p['pass'])) {
            throw new \RuntimeException('Unsupported URL.');
        }
        $port = (int) ($p['port'] ?? ($scheme === 'https' ? 443 : 80));
        if (!in_array($port, [80, 443], true)) {
            throw new \RuntimeException('Port not allowed.');
        }
        $host = trim($host, '[]');
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            if (in_array($host, ['localhost'], true) || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
                throw new \RuntimeException('Host not allowed.');
            }
            $ips = @gethostbynamel($host) ?: [];
        }
        if (!$ips) {
            throw new \RuntimeException('Host not found.');
        }
        foreach ($ips as $ip) {
            if (!self::isPublicIp($ip)) {
                throw new \RuntimeException('Address not allowed.');
            }
        }
        return [$scheme, $host, $port, $ips[0]];
    }

    public static function isPublicIp(string $ip): bool
    {
        // Only IPv4 is fetched (gethostbynamel); an IPv6 literal is refused outright.
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }
        $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        if (defined('FILTER_FLAG_GLOBAL_RANGE')) {
            $flags |= FILTER_FLAG_GLOBAL_RANGE;
        }
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | $flags)) {
            return false;
        }
        // Carrier-grade NAT and benchmarking ranges, for PHP versions without GLOBAL_RANGE.
        $n = ip2long($ip);
        foreach ([['100.64.0.0', 10], ['198.18.0.0', 15], ['192.0.0.0', 24], ['0.0.0.0', 8]] as [$net, $bits]) {
            $mask = -1 << (32 - $bits);
            if (($n & $mask) === (ip2long($net) & $mask)) {
                return false;
            }
        }
        return true;
    }

    /** @return array{0:string,1:string,2:string} [body, final URL, content type] */
    private static function fetch(string $url, int $maxBytes): array
    {
        for ($i = 0; $i <= self::MAX_REDIRECTS; $i++) {
            [$scheme, $host, $port, $ip] = self::check($url);
            $body = '';
            $tooBig = false;
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RESOLVE         => [$host . ':' . $port . ':' . $ip],
                CURLOPT_PROXY           => '',
                CURLOPT_FOLLOWLOCATION  => false,
                CURLOPT_PROTOCOLS       => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_CONNECTTIMEOUT  => 3,
                CURLOPT_TIMEOUT         => self::TIMEOUT,
                CURLOPT_USERAGENT       => 'Mozilla/5.0 (compatible; SUSTPhysicsAlumniPreview/1.0)',
                CURLOPT_HTTPHEADER      => ['Accept: text/html,application/xhtml+xml,image/*;q=0.8,*/*;q=0.5'],
                CURLOPT_ENCODING        => '',
                CURLOPT_SSL_VERIFYPEER  => true,
                CURLOPT_HEADER          => false,
                CURLOPT_WRITEFUNCTION   => static function ($ch, string $chunk) use (&$body, &$tooBig, $maxBytes): int {
                    if (strlen($body) + strlen($chunk) > $maxBytes) {
                        $tooBig = true;
                        return 0; // abort the transfer
                    }
                    $body .= $chunk;
                    return strlen($chunk);
                },
            ]);
            $ok = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
            $location = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            curl_close($ch);

            if ($code >= 300 && $code < 400 && $location !== '') {
                $url = self::absolute($location, $url);
                continue;
            }
            if ((!$ok && !$tooBig) || $code !== 200) {
                throw new \RuntimeException('Fetch failed.');
            }
            // A cut-off HTML page still has its <head>, which is all we need; a cut-off image is useless.
            if ($tooBig && !str_contains(strtolower($type), 'html')) {
                throw new \RuntimeException('Too large.');
            }
            return [$body, $url, $type];
        }
        throw new \RuntimeException('Too many redirects.');
    }

    private static function absolute(string $ref, string $base): string
    {
        if (preg_match('~^https?://~i', $ref)) {
            return $ref;
        }
        $b = parse_url($base);
        $root = ($b['scheme'] ?? 'https') . '://' . ($b['host'] ?? '') . (isset($b['port']) ? ':' . $b['port'] : '');
        if (str_starts_with($ref, '//')) {
            return ($b['scheme'] ?? 'https') . ':' . $ref;
        }
        if (str_starts_with($ref, '/')) {
            return $root . $ref;
        }
        $dir = preg_replace('~/[^/]*$~', '/', $b['path'] ?? '/');
        return $root . $dir . $ref;
    }
}
