<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Mailer;
use App\Core\MemberId;
use App\Core\MemberIdException;
use App\Core\Membership;
use App\Core\MembershipNotice;
use App\Core\Session;

final class AdminController
{
    public function dashboard(): void
    {
        $sub = Membership::subscribedSql('u');
        $stats = [
            'pending'    => (int) DB::value("SELECT COUNT(*) FROM users WHERE status = 'pending' AND email_verified_at IS NOT NULL"),
            'unverified' => (int) DB::value("SELECT COUNT(*) FROM users WHERE status = 'pending' AND email_verified_at IS NULL"),
            'approved'   => (int) DB::value("SELECT COUNT(*) FROM users WHERE status = 'active'"),
            'subscribed' => (int) DB::value("SELECT COUNT(*) FROM users u WHERE u.status = 'active' AND $sub"),
            'life'       => (int) DB::value("SELECT COUNT(*) FROM users WHERE status = 'active' AND membership_type = 'life'"),
            'payments'   => (int) DB::value("SELECT COUNT(*) FROM payments WHERE status = 'pending'"),
            'jobs'       => (int) DB::value("SELECT COUNT(*) FROM jobs WHERE status = 'pending'"),
            'events'     => (int) DB::value("SELECT COUNT(*) FROM events WHERE status = 'published' AND starts_at >= NOW()"),
            'no_id'      => MemberId::missingCount(),
            'check_stale' => MembershipNotice::checkIsStale(),
        ];
        view('admin/dashboard', ['title' => 'Admin', 'stats' => $stats], 'layouts/admin');
    }

    public function members(): void
    {
        $status = (string) input('status', 'pending');
        $q = (string) input('q', '');
        $plan = (string) input('plan', '');
        $where = [];
        $params = [];
        $sub = Membership::subscribedSql('users');
        if ($plan === 'subscribed') {
            $where[] = $sub;
        } elseif ($plan === 'life') {
            $where[] = "membership_type = 'life'";
        } elseif ($plan === 'nonmember') {
            $where[] = "membership_type = 'none'";
        } elseif ($plan === 'expired') {
            $where[] = "membership_type = 'general' AND NOT $sub";
        } else {
            $plan = '';
        }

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
            $where[] = '(full_name LIKE ? OR email LIKE ? OR session LIKE ? OR student_id LIKE ? OR member_id LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like, $like);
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
            'plan'    => $plan,
            'page'    => $page,
            'pages'   => max(1, (int) ceil($total / $perPage)),
            'total'   => $total,
        ], 'layouts/admin');
    }

    public function showMember(string $id): void
    {
        $m = DB::one('SELECT * FROM users WHERE id = ?', [(int) $id]) ?? abort(404);
        view('admin/member', ['title' => $m['full_name'], 'm' => $m, 'idHistory' => MemberId::history((int) $m['id'])], 'layouts/admin');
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
        if (!in_array($role, ['member', 'admin'], true)) {
            abort(400);
        }
        if ((int) $m['id'] === Auth::id()) {
            flash('error', 'You cannot change your own role.');
        } else {
            DB::update('users', ['role' => $role, 'updated_at' => now()], 'id = :id', ['id' => $m['id']]);
            flash('success', $m['full_name'] . ($role === 'admin' ? ' is now an admin.' : ' is no longer an admin.'));
        }
        redirect('/admin/members/' . $m['id']);
    }

    /**
     * Set a member's subscription by hand (e.g. payments received before the online form,
     * or corrections). Approved bank-transfer payments update it automatically.
     */
    public function memberSubscription(string $id): void
    {
        $m = DB::one('SELECT * FROM users WHERE id = ?', [(int) $id]) ?? abort(404);
        $type = (string) input('membership_type');
        $year = (int) input('paid_year');
        $newId = trim((string) input('member_id', ''));
        $before = Membership::state($m);

        // Starting a membership (or General -> Life) gives a member ID: the one typed, or the next in the pattern.
        if (in_array($type, ['general', 'life'], true) && MemberId::needsNew($m, $type)) {
            $idYear = $type === 'general' ? Membership::coverageStartYear() : (int) date('Y');
            try {
                $newId = $newId !== '' ? MemberId::parse($newId, $type)[0] : MemberId::suggest($type, $idYear);
                if (MemberId::isTaken($newId)) {
                    throw new MemberIdException("Member ID $newId is already used by someone else.");
                }
            } catch (MemberIdException $ex) {
                flash('error', $ex->getMessage());
                redirect('/admin/members/' . $m['id']);
            }
        } else {
            $newId = null;
        }

        if ($type === 'life') {
            Membership::applyLife((int) $m['id']);
            $msg = $m['full_name'] . ' is now a life member.';
        } elseif ($type === 'general' && $year >= 2000 && $year <= (int) date('Y') + 10) {
            DB::update('users', [
                'membership_type'       => 'general',
                'membership_paid_until' => $year . '-12-31',
                'membership_since'      => $m['membership_since'] ?? date('Y-m-d'),
                'updated_at'            => now(),
            ], 'id = :id', ['id' => $m['id']]);
            $msg = $m['full_name'] . ' is a General member, paid until 31 Dec ' . $year . '.';
        } elseif ($type === 'none') {
            DB::update('users', ['membership_type' => 'none', 'membership_paid_until' => null, 'updated_at' => now()], 'id = :id', ['id' => $m['id']]);
            $msg = $m['full_name'] . ' is now a non-member (no subscription).';
        } else {
            flash('error', 'Choose a membership type, and a paid-until year for General membership.');
            redirect('/admin/members/' . $m['id']);
        }
        if ($newId !== null) {
            MemberId::assign((int) $m['id'], $type, $newId, (int) date('Y'), Auth::id());
            $msg .= ' Member ID: ' . $newId . '.';
        }
        error_log(sprintf('[membership] admin %d set user %d to %s %s', Auth::id(), $m['id'], $type, $year ?: ''));
        $notify = input('notify_member') === '1';
        if (MembershipNotice::afterChange((int) $m['id'], $before, $notify) !== null) {
            $msg .= $notify ? ' We emailed ' . $m['full_name'] . ' about the change.' : ' No email was sent.';
        }
        flash('success', $msg);
        redirect('/admin/members/' . $m['id']);
    }

    public function assignMissingIds(): void
    {
        $n = MemberId::backfill(Auth::id());
        flash('success', $n . ' member ID' . ($n === 1 ? '' : 's') . ' given.');
        redirect('/admin');
    }

    /** Correct a member's current ID (typo, or the number they had before this site). */
    public function memberIdUpdate(string $id): void
    {
        $m = DB::one('SELECT * FROM users WHERE id = ?', [(int) $id]) ?? abort(404);
        try {
            $new = MemberId::change((int) $m['id'], (string) input('member_id', ''), Auth::id());
            flash('success', 'Member ID set to ' . $new . '.');
        } catch (MemberIdException $ex) {
            Session::withInput(['member_id' => (string) input('member_id')]);
            flash('error', $ex->getMessage());
        }
        redirect('/admin/members/' . $m['id']);
    }

    /** Set the date a member joined, e.g. to match the association's paper records. */
    public function joinedUpdate(string $id): void
    {
        $m = DB::one('SELECT * FROM users WHERE id = ?', [(int) $id]) ?? abort(404);
        $raw = (string) input('membership_since', '');
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
        if (!$d || $d->format('Y-m-d') !== $raw || $raw < '1990-01-01' || $raw > date('Y-m-d')) {
            flash('error', 'Enter a valid joining date between 1 Jan 1990 and today.');
            redirect('/admin/members/' . $m['id']);
        }
        DB::update('users', ['membership_since' => $raw, 'updated_at' => now()], 'id = :id', ['id' => $m['id']]);
        $msg = 'Joining date set to ' . format_date($raw) . '.';

        // Optionally give a member ID whose year matches the joining year (LM-2024-…).
        $year = (int) $d->format('Y');
        if (input('match_id') && $m['member_id']
            && (int) substr((string) $m['member_id'], 3, 4) !== $year) {
            try {
                $new = MemberId::change((int) $m['id'], MemberId::suggest(str_starts_with((string) $m['member_id'], 'LM-') ? 'life' : 'general', $year), Auth::id());
                $msg .= ' Member ID changed to ' . $new . '.';
            } catch (MemberIdException $ex) {
                $msg .= ' The member ID was not changed: ' . $ex->getMessage();
            }
        }
        error_log(sprintf('[membership] admin %d set joining date of user %d to %s', Auth::id(), $m['id'], $raw));
        flash('success', $msg);
        redirect('/admin/members/' . $m['id']);
    }

    public function comingSoon(): void
    {
        view('pages/coming-soon', ['title' => ucfirst(basename(current_path()))], 'layouts/admin');
    }
}
