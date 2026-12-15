<?php
declare(strict_types=1);

namespace App\Core;

final class Middleware
{
    public static function handle(string $name): void
    {
        switch ($name) {
            case 'guest':
                if (Auth::check()) {
                    redirect('/account');
                }
                break;

            case 'auth': // logged in, any status
                if (!Auth::check()) {
                    Session::set('_intended', current_path());
                    flash('info', 'Please log in to continue.');
                    redirect('/login');
                }
                break;

            case 'member': // logged in, verified and approved
                self::handle('auth');
                if (Auth::user()['status'] !== 'active') {
                    flash('warning', 'This page is for approved members. Your account is not active yet.');
                    redirect('/account');
                }
                break;

            case 'executive':
                self::handle('member');
                if (!Auth::hasRole('executive', 'admin')) {
                    abort(403);
                }
                break;

            case 'admin':
                self::handle('member');
                if (!Auth::hasRole('admin')) {
                    abort(403);
                }
                break;

            default:
                throw new \InvalidArgumentException("Unknown middleware: $name");
        }
    }
}
