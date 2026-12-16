<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Route guards:
 *  guest    - not logged in
 *  auth     - logged in (any account status)
 *  approved - account approved by an admin (non-members and expired members included)
 *  member   - approved with a valid subscription (or admin): directory, jobs, RSVP
 *  ec       - executive committee member or admin: news, events, job approvals
 *  admin    - admin only
 */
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

            case 'auth':
                if (!Auth::check()) {
                    Session::set('_intended', current_path());
                    flash('info', 'Please log in to continue.');
                    redirect('/login');
                }
                break;

            case 'approved':
                self::handle('auth');
                if (Auth::user()['status'] !== 'active') {
                    flash('warning', 'This page is available once the committee approves your account.');
                    redirect('/account');
                }
                break;

            case 'member':
                self::handle('approved');
                if (!Membership::hasMemberAccess(Auth::user())) {
                    http_response_code(403);
                    view('pages/members-only', ['title' => 'Members only', 'user' => Auth::user()]);
                    exit;
                }
                break;

            case 'ec':
                self::handle('approved');
                if (!Membership::canManageContent(Auth::user())) {
                    abort(403);
                }
                break;

            case 'admin':
                self::handle('approved');
                if (!Auth::hasRole('admin')) {
                    abort(403);
                }
                break;

            default:
                throw new \InvalidArgumentException("Unknown middleware: $name");
        }
    }
}
