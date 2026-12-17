<?php
declare(strict_types=1);

namespace App\Core;

/**
 * "Keep me logged in" cookies.
 *
 * The cookie holds "selector:validator". The selector finds the row; only a SHA-256 hash of the
 * validator is stored, so a leaked database can't be used to log in. Each time the cookie is used
 * to start a new session the validator is replaced (a stolen, already-used cookie stops working).
 * The previous validator is still accepted for a short moment, so two pages opening at once
 * don't log the member out.
 */
final class Remember
{
    public const COOKIE = 'spa_remember';
    private const GRACE_SECONDS = 120;

    public static function days(): int
    {
        return max(1, (int) config('security.remember_days', 60));
    }

    /** New token for this browser, after a login with "Keep me logged in" ticked. */
    public static function issue(int $userId): void
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $expires = time() + self::days() * 86400;
        DB::insert('remember_tokens', [
            'user_id'        => $userId,
            'selector'       => $selector,
            'validator_hash' => hash('sha256', $validator),
            'user_agent'     => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            'created_at'     => now(),
            'last_used_at'   => now(),
            'expires_at'     => date('Y-m-d H:i:s', $expires),
        ]);
        self::setCookie($selector . ':' . $validator, $expires);
        // Housekeeping now and then.
        if (random_int(1, 20) === 1) {
            DB::query('DELETE FROM remember_tokens WHERE expires_at < NOW()');
        }
    }

    /**
     * If the browser has a valid cookie, returns the member it belongs to and renews the cookie.
     * A bad or expired cookie is removed.
     */
    public static function userFromCookie(): ?array
    {
        $raw = (string) ($_COOKIE[self::COOKIE] ?? '');
        if ($raw === '') {
            return null;
        }
        if (!preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $raw, $m)) {
            self::clearCookie();
            return null;
        }
        [, $selector, $validator] = $m;
        $row = DB::one('SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW()', [$selector]);
        if ($row === null) {
            self::clearCookie();
            return null;
        }

        $hash = hash('sha256', $validator);
        $current = hash_equals($row['validator_hash'], $hash);
        $recentPrev = !$current && $row['prev_hash'] !== null && $row['rotated_at'] !== null
            && hash_equals($row['prev_hash'], $hash)
            && strtotime((string) $row['rotated_at']) > time() - self::GRACE_SECONDS;

        if (!$current && !$recentPrev) {
            // Right selector, wrong secret: someone may have copied this cookie. End this device's token.
            DB::query('DELETE FROM remember_tokens WHERE id = ?', [$row['id']]);
            self::clearCookie();
            return null;
        }

        $user = DB::one('SELECT * FROM users WHERE id = ?', [$row['user_id']]);
        if ($user === null || in_array($user['status'], ['suspended', 'rejected'], true)) {
            DB::query('DELETE FROM remember_tokens WHERE id = ?', [$row['id']]);
            self::clearCookie();
            return null;
        }

        if ($current) {
            // Replace the secret and push the expiry forward: active members stay logged in.
            $newValidator = bin2hex(random_bytes(32));
            $expires = time() + self::days() * 86400;
            DB::update('remember_tokens', [
                'validator_hash' => hash('sha256', $newValidator),
                'prev_hash'      => $row['validator_hash'],
                'rotated_at'     => now(),
                'last_used_at'   => now(),
                'expires_at'     => date('Y-m-d H:i:s', $expires),
            ], 'id = :id', ['id' => $row['id']]);
            self::setCookie($selector . ':' . $newValidator, $expires);
        }
        // With the previous secret (a parallel request) the browser already has, or is getting, the new cookie.
        return $user;
    }

    /** Forget this browser (logout). */
    public static function forgetCurrent(): void
    {
        $raw = (string) ($_COOKIE[self::COOKIE] ?? '');
        if (preg_match('/^([a-f0-9]{24}):/', $raw, $m)) {
            DB::query('DELETE FROM remember_tokens WHERE selector = ?', [$m[1]]);
        }
        self::clearCookie();
    }

    /** Forget every device of a member (password change or reset). Optionally keep this browser's. */
    public static function forgetAll(int $userId, bool $keepCurrent = false): void
    {
        $raw = (string) ($_COOKIE[self::COOKIE] ?? '');
        if ($keepCurrent && preg_match('/^([a-f0-9]{24}):/', $raw, $m)) {
            DB::query('DELETE FROM remember_tokens WHERE user_id = ? AND selector <> ?', [$userId, $m[1]]);
            return;
        }
        DB::query('DELETE FROM remember_tokens WHERE user_id = ?', [$userId]);
        if (!$keepCurrent) {
            self::clearCookie();
        }
    }

    private static function setCookie(string $value, int $expires): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie(self::COOKIE, $value, [
            'expires'  => $expires,
            'path'     => '/',
            'secure'   => Session::secure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE] = $value;
    }

    private static function clearCookie(): void
    {
        unset($_COOKIE[self::COOKIE]);
        if (headers_sent()) {
            return;
        }
        setcookie(self::COOKIE, '', [
            'expires'  => time() - 42000,
            'path'     => '/',
            'secure'   => Session::secure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
