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
        $secure = (bool) config('security.secure_cookies', true)
            && (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off'
                || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_name('spa_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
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
