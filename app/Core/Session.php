<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        // Keep our own session files. Shared hosts often clean the common session folder
        // after about 24 minutes, which logged members out while they were still reading.
        $dir = BASE_PATH . '/storage/sessions';
        if ((is_dir($dir) || @mkdir($dir, 0700, true)) && is_writable($dir)) {
            session_save_path($dir);
            ini_set('session.gc_probability', '1');
            ini_set('session.gc_divisor', '100');
        }
        ini_set('session.gc_maxlifetime', (string) (self::idleHours() * 3600));

        session_name('spa_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => self::secure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();

        // Move one-request data (flash messages, old input, errors) out of the way.
        $_SESSION['_flash_now'] = $_SESSION['_flash_next'] ?? [];
        $_SESSION['_flash_next'] = [];
        $_SESSION['_old'] = $_SESSION['_old_next'] ?? [];
        $_SESSION['_errors'] = $_SESSION['_errors_next'] ?? [];
        unset($_SESSION['_old_next'], $_SESSION['_errors_next']);
    }

    /** Hours of inactivity before a login without "Keep me logged in" ends. */
    public static function idleHours(): int
    {
        return max(1, (int) config('security.session_hours', 24));
    }

    /** Send cookies only over HTTPS when the site runs on HTTPS. */
    public static function secure(): bool
    {
        return (bool) config('security.secure_cookies', true)
            && ((($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off')
                || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash_next'][] = ['type' => $type, 'message' => $message];
    }

    /** Messages to show on this request. */
    public static function messages(): array
    {
        return $_SESSION['_flash_now'] ?? [];
    }

    /** Keep submitted input and errors for the next request (after a redirect). */
    public static function withInput(array $input, array $errors = []): void
    {
        unset($input['password'], $input['password_confirmation'], $input['_token']);
        $_SESSION['_old_next'] = $input;
        $_SESSION['_errors_next'] = $errors;
    }
}
