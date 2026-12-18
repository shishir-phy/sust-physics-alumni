<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = Session::get('user_id');
            if ($id) {
                self::$user = DB::one('SELECT * FROM users WHERE id = ?', [$id]);
                if (self::$user && Session::get('pw') === null) {
                    Session::set('pw', self::fingerprint(self::$user)); // session from before this check existed
                }
                if (!self::$user || in_array(self::$user['status'], ['suspended', 'rejected'], true)
                    || !hash_equals(self::fingerprint(self::$user), (string) Session::get('pw'))) {
                    // Gone, blocked, or the password changed since this session logged in.
                    self::$user = null;
                    Session::forget('user_id');
                    Session::forget('pw');
                }
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user() ? (int) self::user()['id'] : null;
    }

    public static function hasRole(string ...$roles): bool
    {
        $u = self::user();
        return $u !== null && in_array($u['role'], $roles, true);
    }

    /** Start a session from a "Keep me logged in" cookie when the browser has no login yet. */
    public static function restoreFromCookie(): void
    {
        if (Session::get('user_id') || empty($_COOKIE[Remember::COOKIE])) {
            return;
        }
        try {
            $user = Remember::userFromCookie();
        } catch (\Throwable $e) {
            // e.g. migration 012 not run yet: carry on logged out rather than break every page.
            error_log('Remember-me restore failed: ' . $e->getMessage());
            return;
        }
        if ($user !== null) {
            self::login($user);
        }
    }

    public static function login(array $user, bool $remember = false): void
    {
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        $hash = $user['password_hash'] ?? DB::value('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        Session::set('pw', self::fingerprint(['password_hash' => $hash]));
        DB::update('users', ['last_login_at' => now()], 'id = :id', ['id' => $user['id']]);
        if ($remember) {
            try {
                Remember::issue((int) $user['id']);
            } catch (\Throwable $e) {
                error_log('Remember-me issue failed: ' . $e->getMessage());
            }
        }
        self::$user = null;
        self::$loaded = false;
    }

    /** Short value tied to the current password: changing the password ends every other session. */
    private static function fingerprint(array $user): string
    {
        return substr(hash_hmac('sha256', (string) $user['password_hash'], 'spaa-session'), 0, 32);
    }

    /** Keep this browser logged in after its own password change (other sessions end). */
    public static function refreshFingerprint(string $newHash): void
    {
        Session::regenerate();
        Session::set('pw', self::fingerprint(['password_hash' => $newHash]));
        self::$user = null;
        self::$loaded = false;
    }

    public static function logout(): void
    {
        try {
            Remember::forgetCurrent();
        } catch (\Throwable $e) {
            error_log('Remember-me forget failed: ' . $e->getMessage());
        }
        Session::destroy();
        Session::start();
        self::$user = null;
        self::$loaded = true;
    }

    /** Too many recent failures for this email or IP? */
    public static function isThrottled(string $email): bool
    {
        $max = (int) config('security.max_login_attempts', 5);
        // Per email, plus a looser per-IP limit so one shared network (e.g. a campus) isn't locked out by one person.
        $row = DB::one(
            'SELECT SUM(email = ?) AS by_email, COUNT(*) AS by_ip FROM login_attempts
             WHERE (email = ? OR ip = ?) AND attempted_at > (NOW() - INTERVAL 15 MINUTE)',
            [$email, $email, client_ip()]
        );
        return (int) $row['by_email'] >= $max || (int) $row['by_ip'] >= $max * 4;
    }

    public static function recordFailure(string $email): void
    {
        DB::insert('login_attempts', ['email' => $email, 'ip' => client_ip(), 'attempted_at' => now()]);
    }

    public static function clearFailures(string $email): void
    {
        DB::query('DELETE FROM login_attempts WHERE email = ? OR attempted_at < (NOW() - INTERVAL 1 DAY)', [$email]);
    }
}
