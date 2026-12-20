<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Bank-transfer payments. Everyone pays the same way:
 *   1. transfer the money to one of the association's bank accounts;
 *   2. submit the transaction details (and optionally a receipt) on the website;
 *   3. an admin checks the bank statement and approves or rejects.
 * Approval is what activates a membership or confirms an event registration.
 */
final class Payments
{
    public const PURPOSES = [
        'annual_fee'      => 'General membership',
        'life_membership' => 'Life membership',
        'event'           => 'Event registration',
        'donation'        => 'Donation',
        'other'           => 'Other',
    ];

    public static function bankAccounts(bool $activeOnly = true): array
    {
        return DB::all('SELECT * FROM bank_accounts' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, id');
    }

    /** Short description of what a payment is for, e.g. "General membership 2027–2028". */
    public static function describe(array $p): string
    {
        $label = self::PURPOSES[$p['purpose']] ?? $p['purpose'];
        if ($p['purpose'] === 'annual_fee') {
            if ($p['covers_from']) {
                return $label . ' ' . $p['covers_from'] . ($p['covers_to'] != $p['covers_from'] ? '–' . $p['covers_to'] : '');
            }
            return $label . ', ' . (int) $p['years'] . ' year' . ((int) $p['years'] > 1 ? 's' : '');
        }
        if ($p['purpose'] === 'event' && !empty($p['event_title'])) {
            return $label . ': ' . $p['event_title'];
        }
        return $label;
    }

    /** Payment row with the joined fields the screens need. */
    public static function find(int $id): ?array
    {
        return DB::one(
            "SELECT p.*, u.full_name AS user_name, u.email AS user_email, u.session AS user_session,
                    b.bank_name AS to_bank, b.account_number AS to_account,
                    e.title AS event_title, e.slug AS event_slug, r.status AS reg_status,
                    rv.full_name AS reviewer_name
             FROM payments p
             LEFT JOIN users u ON u.id = p.user_id
             LEFT JOIN bank_accounts b ON b.id = p.bank_account_id
             LEFT JOIN event_registrations r ON p.purpose = 'event' AND r.id = p.reference_id
             LEFT JOIN events e ON e.id = r.event_id
             LEFT JOIN users rv ON rv.id = p.reviewed_by
             WHERE p.id = ?",
            [$id]
        );
    }

    /** Pending payment already submitted for this purpose (to warn about duplicates). */
    public static function pendingFor(int $userId, string $purpose, ?int $referenceId = null): ?array
    {
        return DB::one(
            "SELECT * FROM payments WHERE user_id = ? AND purpose = ? AND status = 'pending'"
            . ($referenceId ? ' AND reference_id = ?' : '') . ' ORDER BY id DESC LIMIT 1',
            $referenceId ? [$userId, $purpose, $referenceId] : [$userId, $purpose]
        );
    }

    /** Store a submitted payment and run the side effects of submitting. Returns the new id. */
    public static function record(array $row): int
    {
        $id = DB::insert('payments', $row + ['status' => 'pending', 'submitted_ip' => client_ip(), 'created_at' => now()]);
        if ($row['purpose'] === 'event' && !empty($row['reference_id'])) {
            DB::query(
                "UPDATE event_registrations SET status = 'payment_submitted', updated_at = NOW() WHERE id = ? AND status = 'awaiting_payment'",
                [$row['reference_id']]
            );
        }
        $p = self::find($id);
        Mailer::toAdmins('Payment to verify: ' . money($p['amount']) . ' from ' . $p['sender_name'], 'admin_new_payment', ['p' => $p]);
        return $id;
    }

    /** Approve: activates membership / confirms registration, emails the payer. */
    public static function approve(int $id, int $adminId, ?string $note, ?string $memberId = null): array
    {
        $pdo = DB::pdo();
        $pdo->beginTransaction();
        $p = DB::one('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$id]);
        if (!$p || $p['status'] !== 'pending') {
            $pdo->rollBack();
            throw new \RuntimeException('This payment has already been reviewed.');
        }
        $extra = [];
        try {
            $u = $p['user_id'] ? DB::one('SELECT * FROM users WHERE id = ? FOR UPDATE', [$p['user_id']]) : null;
            $stateBefore = $u ? Membership::state($u) : null;
            switch ($p['purpose']) {
                case 'annual_fee':
                    if ($u) {
                        [$from, $to] = Membership::applyAnnual((int) $u['id'], max(1, (int) $p['years']));
                        if ($from) {
                            $extra = ['covers_from' => $from, 'covers_to' => $to];
                            if (MemberId::needsNew($u, 'general')) {
                                MemberId::assign((int) $u['id'], 'general', $memberId, $from, $adminId);
                            }
                        }
                    }
                    break;
                case 'life_membership':
                    if ($u) {
                        Membership::applyLife((int) $u['id']);
                        if (MemberId::needsNew($u, 'life')) {
                            MemberId::assign((int) $u['id'], 'life', $memberId, (int) date('Y'), $adminId);
                        }
                    }
                    break;
                case 'event':
                    if ($p['reference_id']) {
                        DB::query(
                            "UPDATE event_registrations SET status = 'confirmed', updated_at = NOW() WHERE id = ? AND status <> 'cancelled'",
                            [$p['reference_id']]
                        );
                    }
                    break;
            }
            DB::update('payments', $extra + [
                'status' => 'approved', 'reviewed_by' => $adminId, 'reviewed_at' => now(), 'admin_note' => $note,
            ], 'id = :id', ['id' => $id]);
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        $pdo->commit();

        $p = self::find($id);
        // The payment email also tells the member about a status change (no second email).
        $p['status_change'] = ($stateBefore !== null && $p['user_id'])
            ? MembershipNotice::afterChange((int) $p['user_id'], $stateBefore, false)
            : null;
        self::notifyPayer($p, 'payment_approved', 'Payment received: ' . self::describe($p));
        return $p;
    }

    /** Reject: an event place goes back to "awaiting payment" so the member can resubmit. */
    public static function reject(int $id, int $adminId, ?string $note): array
    {
        $p = DB::one('SELECT * FROM payments WHERE id = ?', [$id]);
        // Only a still-pending payment changes, so two admins can't review it at once.
        $changed = $p ? DB::update('payments', [
            'status' => 'rejected', 'reviewed_by' => $adminId, 'reviewed_at' => now(), 'admin_note' => $note,
        ], "id = :id AND status = 'pending'", ['id' => $id]) : 0;
        if (!$changed) {
            throw new \RuntimeException('This payment has already been reviewed.');
        }
        if ($p['purpose'] === 'event' && $p['reference_id']) {
            DB::query(
                "UPDATE event_registrations SET status = 'awaiting_payment', updated_at = NOW() WHERE id = ? AND status = 'payment_submitted'",
                [$p['reference_id']]
            );
        }
        $p = self::find($id);
        self::notifyPayer($p, 'payment_rejected', 'We could not verify your payment');
        return $p;
    }

    private static function notifyPayer(array $p, string $template, string $subject): void
    {
        $to = $p['user_email'] ?: $p['payer_email'];
        if ($to) {
            Mailer::send($to, $subject, $template, ['p' => $p, 'name' => $p['user_name'] ?: $p['sender_name']]);
        }
    }
}
