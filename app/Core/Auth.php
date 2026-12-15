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
                if (!self::$user || in_array(self::$user['status'], ['suspended', 'rejected'], true)) {
                    self::$user = null;
                    Session::forget('user_id');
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

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        DB::update('users', ['last_login_at' => now()], 'id = :id', ['id' => $user['id']]);
        self::$user = null;
        self::$loaded = false;
    }

    public static function logout(): void
    {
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
