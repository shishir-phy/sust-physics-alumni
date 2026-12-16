<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\MemberIdException;
use App\Core\Payments;
use App\Core\Session;
use App\Core\Validator;

/** Admin: review payments, manage the bank accounts shown to payers. */
final class AdminPaymentController
{
    public function index(): void
    {
        $status = (string) input('status', 'pending');
        if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }
        $purpose = (string) input('purpose', '');
        $q = trim((string) input('q', ''));
        $from = (string) input('from', '');
        $to = (string) input('to', '');

        $where = [];
        $params = [];
        if ($status !== 'all') {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        if (isset(Payments::PURPOSES[$purpose])) {
            $where[] = 'p.purpose = ?';
            $params[] = $purpose;
        }
        if ($q !== '') {
            $where[] = '(p.transaction_ref LIKE ? OR p.sender_name LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR p.payer_email LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%");
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[] = 'p.transfer_date >= ?';
            $params[] = $from;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[] = 'p.transfer_date <= ?';
            $params[] = $to;
        }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $base = "FROM payments p LEFT JOIN users u ON u.id = p.user_id
                 LEFT JOIN event_registrations r ON p.purpose = 'event' AND r.id = p.reference_id
                 LEFT JOIN events e ON e.id = r.event_id
                 LEFT JOIN bank_accounts b ON b.id = p.bank_account_id $sqlWhere";
        $select = 'SELECT p.*, u.full_name AS user_name, u.email AS user_email, e.title AS event_title, b.bank_name AS to_bank, b.account_number AS to_account';

        if (input('format') === 'csv') {
            $rows = DB::all("$select $base ORDER BY p.transfer_date DESC, p.id DESC", $params);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="payments-' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Submitted', 'Transfer date', 'Status', 'For', 'Amount (BDT)', 'Member', 'Member email', 'Sender name', 'Sender bank', 'Sender account', 'Transaction ID', 'Paid into', 'Donor email', 'Note', 'Admin note', 'Reviewed']);
            foreach ($rows as $r) {
                csv_row($out, [
                    $r['id'], $r['created_at'], $r['transfer_date'], $r['status'], Payments::describe($r), $r['amount'],
                    $r['user_name'], $r['user_email'], $r['sender_name'], $r['sender_bank'], $r['sender_account'], $r['transaction_ref'],
                    trim(($r['to_bank'] ?? '') . ' ' . ($r['to_account'] ?? '')), $r['payer_email'], $r['member_note'], $r['admin_note'], $r['reviewed_at'],
                ]);
            }
            exit;
        }

        $p = paginate((int) DB::value("SELECT COUNT(*) $base", $params), 30);
        $rows = DB::all("$select $base ORDER BY p.created_at DESC LIMIT {$p['limit']} OFFSET {$p['offset']}", $params);
        $total = (float) DB::value("SELECT COALESCE(SUM(p.amount), 0) $base", $params);
        $counts = [];
        foreach (DB::all('SELECT status, COUNT(*) n FROM payments GROUP BY status') as $c) {
            $counts[$c['status']] = (int) $c['n'];
        }
        view('admin/payments/index', [
            'title' => 'Payments', 'rows' => $rows, 'p' => $p, 'total' => $total, 'counts' => $counts,
            'f' => ['status' => $status, 'purpose' => $purpose, 'q' => $q, 'from' => $from, 'to' => $to],
        ], 'layouts/admin');
    }

    public function show(string $id): void
    {
        $pay = Payments::find((int) $id) ?? abort(404);
        $dupes = DB::all(
            "SELECT id, status, amount, created_at FROM payments WHERE id <> ? AND (transaction_ref = ? OR (user_id IS NOT NULL AND user_id = ? AND purpose = ? AND status = 'pending'))",
            [$pay['id'], $pay['transaction_ref'], $pay['user_id'], $pay['purpose']]
        );
        $member = $pay['user_id'] ? DB::one('SELECT * FROM users WHERE id = ?', [$pay['user_id']]) : null;
        view('admin/payments/show', ['title' => 'Payment #' . $pay['id'], 'pay' => $pay, 'dupes' => $dupes, 'member' => $member], 'layouts/admin');
    }

    public function review(string $id): void
    {
        $action = (string) input('action');
        $note = mb_substr(trim((string) input('note', '')), 0, 500) ?: null;
        try {
            if ($action === 'approve') {
                $before = DB::one('SELECT u.member_id FROM payments p LEFT JOIN users u ON u.id = p.user_id WHERE p.id = ?', [(int) $id]);
                try {
                    $pay = Payments::approve((int) $id, (int) Auth::id(), $note, input('member_id') !== null ? (string) input('member_id') : null);
                } catch (MemberIdException $ex) {
                    Session::withInput(['member_id' => (string) input('member_id')]);
                    flash('error', $ex->getMessage());
                    redirect('/admin/payments/' . (int) $id);
                }
                $msg = 'Payment approved. ';
                $after = $pay['user_id'] ? DB::value('SELECT member_id FROM users WHERE id = ?', [$pay['user_id']]) : null;
                if ($after && $after !== ($before['member_id'] ?? null)) {
                    $msg .= "Member ID $after given. ";
                }
                $msg .= match ($pay['purpose']) {
                    'annual_fee'      => $pay['covers_from'] ? "Membership extended to cover {$pay['covers_from']}–{$pay['covers_to']}." : 'Note: this member is a life member, so nothing changed.',
                    'life_membership' => 'The member is now a life member.',
                    'event'           => $pay['reg_status'] === 'cancelled' ? 'Note: this registration was cancelled; the place was not restored.' : 'The registration is confirmed.',
                    default           => 'Recorded.',
                };
                flash('success', $msg . ' The payer was emailed.');
            } elseif ($action === 'reject') {
                if ($note === null) {
                    flash('error', 'Please add a short reason so the payer knows what to fix.');
                    redirect('/admin/payments/' . (int) $id);
                }
                Payments::reject((int) $id, (int) Auth::id(), $note);
                flash('success', 'Payment rejected. The payer was emailed with your reason.');
            } else {
                abort(400);
            }
        } catch (\RuntimeException $ex) {
            flash('error', $ex->getMessage());
        }
        redirect('/admin/payments?status=pending');
    }

    public function receipt(string $id): void
    {
        $p = DB::one('SELECT * FROM payments WHERE id = ?', [(int) $id]) ?? abort(404);
        PaymentController::sendReceipt($p);
    }

    // ------------------------------------------------------------------ bank accounts

    public function accounts(): void
    {
        view('admin/payments/accounts', ['title' => 'Bank accounts', 'accounts' => Payments::bankAccounts(false)], 'layouts/admin');
    }

    public function accountForm(string $id = ''): void
    {
        $acc = $id !== '' ? (DB::one('SELECT * FROM bank_accounts WHERE id = ?', [(int) $id]) ?? abort(404)) : [
            'id' => null, 'bank_name' => '', 'account_name' => 'SUST Physics Alumni Association', 'account_number' => '',
            'branch' => '', 'routing_number' => '', 'swift_code' => '', 'instructions' => '', 'is_active' => 1, 'sort_order' => 10,
        ];
        view('admin/payments/account-form', ['title' => $acc['id'] ? 'Edit bank account' : 'Add bank account', 'acc' => $acc], 'layouts/admin');
    }

    public function saveAccount(string $id = ''): void
    {
        $existing = $id !== '' ? (DB::one('SELECT * FROM bank_accounts WHERE id = ?', [(int) $id]) ?? abort(404)) : null;
        $v = Validator::make($_POST, [
            'bank_name'      => 'required|max:120',
            'account_name'   => 'required|max:150',
            'account_number' => 'required|max:60',
            'branch'         => 'max:120',
            'routing_number' => 'max:30',
            'swift_code'     => 'max:20',
            'instructions'   => 'max:500',
            'sort_order'     => 'int',
        ]);
        if ($v->fails()) {
            Session::withInput($_POST, $v->errors());
            redirect($existing ? '/admin/bank-accounts/' . $existing['id'] . '/edit' : '/admin/bank-accounts/new');
        }
        $n = fn (string $k) => ($x = trim((string) ($_POST[$k] ?? ''))) === '' ? null : $x;
        $row = [
            'bank_name' => trim((string) $_POST['bank_name']), 'account_name' => trim((string) $_POST['account_name']),
            'account_number' => trim((string) $_POST['account_number']), 'branch' => $n('branch'), 'routing_number' => $n('routing_number'),
            'swift_code' => $n('swift_code'), 'instructions' => $n('instructions'),
            'is_active' => empty($_POST['is_active']) ? 0 : 1, 'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        ];
        if ($existing) {
            DB::update('bank_accounts', $row, 'id = :id', ['id' => $existing['id']]);
        } else {
            DB::insert('bank_accounts', $row + ['created_at' => now()]);
        }
        flash('success', 'Bank account saved.');
        redirect('/admin/bank-accounts');
    }
}
