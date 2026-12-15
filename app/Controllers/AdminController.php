<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Mailer;

final class AdminController
{
    public function dashboard(): void
    {
        $stats = [
            'pending'   => (int) DB::value("SELECT COUNT(*) FROM users WHERE status = 'pending' AND email_verified_at IS NOT NULL"),
            'unverified'=> (int) DB::value("SELECT COUNT(*) FROM users WHERE status = 'pending' AND email_verified_at IS NULL"),
            'active'    => (int) DB::value("SELECT COUNT(*) FROM users WHERE status = 'active'"),
            'payments'  => (int) DB::value("SELECT COUNT(*) FROM payments WHERE status = 'pending'"),
            'jobs'      => (int) DB::value("SELECT COUNT(*) FROM jobs WHERE status = 'pending'"),
        ];
        view('admin/dashboard', ['title' => 'Admin', 'stats' => $stats], 'layouts/admin');
    }

    public function members(): void
    {
        $status = (string) input('status', 'pending');
        $q = (string) input('q', '');
        $where = [];
        $params = [];

        if ($status === 'unverified') {
            $where[] = "status = 'pending' AND email_verified_at IS NULL";
        } elseif ($status === 'pending') {
            $where[] = "status = 'pending' AND email_verified_at IS NOT NULL";
        } elseif (in_array($status, ['active', 'rejected', 'suspended'], true)) {
            $where[] = 'status = ?';
            $params[] = $status;
        } else {
            $status = 'all';
        }
        if ($q !== '') {
            $where[] = '(full_name LIKE ? OR email LIKE ? OR session LIKE ? OR student_id LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $page = max(1, (int) input('page', 1));
        $perPage = 30;
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $total = (int) DB::value("SELECT COUNT(*) FROM users $sqlWhere", $params);
        $members = DB::all(
            "SELECT * FROM users $sqlWhere ORDER BY created_at DESC LIMIT $perPage OFFSET " . (($page - 1) * $perPage),
            $params
        );

        view('admin/members', [
            'title'   => 'Members',
            'members' => $members,
            'status'  => $status,
            'q'       => $q,
            'page'    => $page,
            'pages'   => max(1, (int) ceil($total / $perPage)),
            'total'   => $total,
        ], 'layouts/admin');
    }

    public function showMember(string $id): void
    {
        $m = DB::one('SELECT * FROM users WHERE id = ?', [(int) $id]) ?? abort(404);
        view('admin/member', ['title' => $m['full_name'], 'm' => $m], 'layouts/admin');
    }

    /** approve | reject | suspend | reactivate */
    public function memberAction(string $id): void
    {
        $m = DB::one('SELECT * FROM users WHERE id = ?', [(int) $id]) ?? abort(404);
        $action = (string) input('action');
        $note = mb_substr((string) input('note', ''), 0, 255) ?: null;

        if ((int) $m['id'] === Auth::id() && $action !== 'approve') {
            flash('error', 'You cannot change your own account status.');
            redirect('/admin/members/' . $m['id']);
        }

        switch ($action) {
            case 'approve':
            case 'reactivate':
                DB::update('users', [
                    'status' => 'active', 'approved_by' => Auth::id(), 'approved_at' => now(),
                    'admin_note' => $note, 'updated_at' => now(),
                    // An admin approving vouches for the address too.
                    'email_verified_at' => $m['email_verified_at'] ?? now(),
                ], 'id = :id', ['id' => $m['id']]);
                if ($m['status'] !== 'active') {
                    Mailer::send($m['email'], 'Your SUST Physics Alumni membership is approved', 'member_approved', ['name' => $m['full_name']]);
                }
                flash('success', $m['full_name'] . ' is now an active member.');
                break;

            case 'reject':
                DB::update('users', ['status' => 'rejected', 'admin_note' => $note, 'updated_at' => now()], 'id = :id', ['id' => $m['id']]);
                Mailer::send($m['email'], 'About your SUST Physics Alumni registration', 'member_rejected', ['name' => $m['full_name'], 'note' => $note]);
                flash('success', 'Registration for ' . $m['full_name'] . ' was rejected.');
                break;

            case 'suspend':
                DB::update('users', ['status' => 'suspended', 'admin_note' => $note, 'updated_at' => now()], 'id = :id', ['id' => $m['id']]);
                flash('success', $m['full_name'] . ' has been suspended.');
                break;

            default:
                abort(400);
        }
        redirect('/admin/members/' . $m['id']);
    }

    public function memberRole(string $id): void
    {
        $m = DB::one('SELECT * FROM users WHERE id = ?', [(int) $id]) ?? abort(404);
        $role = (string) input('role');
        if (!in_array($role, ['member', 'executive', 'admin'], true)) {
            abort(400);
        }
        if ((int) $m['id'] === Auth::id()) {
            flash('error', 'You cannot change your own role.');
        } else {
            DB::update('users', ['role' => $role, 'updated_at' => now()], 'id = :id', ['id' => $m['id']]);
            flash('success', $m['full_name'] . ' is now ' . ($role === 'admin' ? 'an admin' : 'a' . ($role === 'executive' ? 'n executive' : ' member')) . '.');
        }
        redirect('/admin/members/' . $m['id']);
    }

    public function comingSoon(): void
    {
        view('pages/coming-soon', ['title' => ucfirst(basename(current_path()))], 'layouts/admin');
    }
}
