<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Membership;
use App\Core\Payments;
use App\Core\Session;
use App\Core\Settings;
use App\Core\Upload;
use App\Core\Validator;

/** Member- and visitor-facing payment forms: membership, event fees, donations. */
final class PaymentController
{
    public const MAX_YEARS = 5;

    // ------------------------------------------------------------------ membership

    public function membershipForm(): void
    {
        $u = Auth::user();
        $plan = input('plan') === 'life' ? 'life' : 'general';
        if ($u['membership_type'] === 'life') {
            flash('info', 'You are already a life member. Thank you!');
            redirect('/account');
        }
        $years = max(1, min(self::MAX_YEARS, (int) input('years', 1)));
        view('payments/membership', [
            'title'    => 'Pay for membership',
            'user'     => $u,
            'plan'     => $plan,
            'years'    => $years,
            'annual'   => (int) Settings::get('annual_fee', '1000'),
            'life'     => (int) Settings::get('life_membership_fee', '10000'),
            'accounts' => Payments::bankAccounts(),
            'pending'  => DB::all("SELECT * FROM payments WHERE user_id = ? AND purpose IN ('annual_fee','life_membership') AND status = 'pending'", [$u['id']]),
        ]);
    }

    public function submitMembership(): void
    {
        $u = Auth::user();
        if ($u['membership_type'] === 'life') {
            redirect('/account');
        }
        $plan = input('plan') === 'life' ? 'life' : 'general';
        $years = max(1, min(self::MAX_YEARS, (int) input('years', 1)));
        $amount = $plan === 'life'
            ? (int) Settings::get('life_membership_fee', '10000')
            : $years * (int) Settings::get('annual_fee', '1000');

        $row = $this->validateTransfer('/pay/membership?plan=' . $plan . '&years=' . $years);
        Payments::record($row + [
            'user_id' => $u['id'],
            'purpose' => $plan === 'life' ? 'life_membership' : 'annual_fee',
            'years'   => $plan === 'life' ? null : $years,
            'amount'  => $amount,
        ]);
        flash('success', 'Thank you! We received your payment details. Your membership will be activated as soon as an admin confirms the transfer. You’ll get an email.');
        redirect('/account/payments');
    }

    // ------------------------------------------------------------------ event registration fee

    public function eventForm(string $slug): void
    {
        [$event, $reg] = $this->ownRegistration($slug);
        view('payments/event', [
            'title'    => 'Pay for ' . $event['title'],
            'event'    => $event,
            'reg'      => $reg,
            'accounts' => Payments::bankAccounts(),
        ]);
    }

    public function submitEvent(string $slug): void
    {
        [$event, $reg] = $this->ownRegistration($slug);
        $row = $this->validateTransfer('/events/' . $slug . '/pay');
        Payments::record($row + [
            'user_id'      => Auth::id(),
            'purpose'      => 'event',
            'reference_id' => $reg['id'],
            'amount'       => $reg['amount_due'],
        ]);
        flash('success', 'Thank you! Your place will be confirmed as soon as an admin verifies the transfer.');
        redirect('/events/' . $slug);
    }

    /** The logged-in user's registration that is waiting for payment. */
    private function ownRegistration(string $slug): array
    {
        $event = DB::one('SELECT * FROM events WHERE slug = ?', [$slug]) ?? abort(404);
        $reg = DB::one('SELECT * FROM event_registrations WHERE event_id = ? AND user_id = ?', [$event['id'], Auth::id()]);
        if (!$reg || $reg['status'] !== 'awaiting_payment' || (float) $reg['amount_due'] <= 0) {
            flash('info', $reg && $reg['status'] === 'payment_submitted'
                ? 'Your payment details are already with the committee for checking.'
                : 'There is nothing to pay for this event.');
            redirect('/events/' . $slug);
        }
        return [$event, $reg];
    }

    // ------------------------------------------------------------------ donations (anyone)

    public function donateForm(): void
    {
        $donors = DB::all(
            "SELECT COALESCE(u.full_name, p.sender_name) AS name, u.session, MAX(p.reviewed_at) AS last_at
             FROM payments p LEFT JOIN users u ON u.id = p.user_id
             WHERE p.purpose = 'donation' AND p.status = 'approved' AND p.donor_display = 'name'
             GROUP BY COALESCE(u.full_name, p.sender_name), u.session ORDER BY last_at DESC LIMIT 60"
        );
        view('payments/donate', ['title' => 'Donate', 'accounts' => Payments::bankAccounts(), 'donors' => $donors]);
    }

    public function submitDonation(): void
    {
        // Honeypot: a hidden field only bots fill in.
        if (!empty($_POST['website'])) {
            redirect('/donate');
        }
        $u = Auth::user();
        // Simple flood limit for visitors without an account.
        if (!$u && (int) DB::value("SELECT COUNT(*) FROM payments WHERE user_id IS NULL AND submitted_ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)", [client_ip()]) >= 5) {
            flash('error', 'Too many submissions from your network. Please try again later or contact us.');
            redirect('/donate');
        }
        $extraRules = ['amount' => 'required|between:1,100000000', 'donor_display' => 'required|in:name,anonymous'];
        if (!$u) {
            $extraRules['payer_email'] = 'required|email|max:190';
        }
        $row = $this->validateTransfer('/donate', $extraRules, ['payer_email' => 'Your email', 'donor_display' => 'Show my name']);
        Payments::record($row + [
            'user_id'       => $u['id'] ?? null,
            'purpose'       => 'donation',
            'amount'        => (int) $_POST['amount'],
            'donor_display' => $_POST['donor_display'],
            'payer_email'   => $u ? null : strtolower(trim((string) $_POST['payer_email'])),
        ]);
        flash('success', 'Thank you for your generosity! We’ll email you once the transfer is confirmed.');
        redirect($u ? '/account/payments' : '/donate');
    }

    // ------------------------------------------------------------------ my payments

    public function mine(): void
    {
        $rows = DB::all(
            "SELECT p.*, e.title AS event_title FROM payments p
             LEFT JOIN event_registrations r ON p.purpose = 'event' AND r.id = p.reference_id
             LEFT JOIN events e ON e.id = r.event_id
             WHERE p.user_id = ? ORDER BY p.created_at DESC",
            [Auth::id()]
        );
        view('payments/mine', ['title' => 'My payments', 'rows' => $rows]);
    }

    public function receipt(string $id): void
    {
        $p = DB::one('SELECT * FROM payments WHERE id = ?', [(int) $id]) ?? abort(404);
        if ((int) $p['user_id'] !== Auth::id() && !is_admin()) {
            abort(404);
        }
        self::sendReceipt($p);
    }

    public static function sendReceipt(array $p): never
    {
        $abs = Upload::receiptPath($p['receipt_path']) ?? abort(404);
        $pdf = str_ends_with($abs, '.pdf');
        header('Content-Type: ' . ($pdf ? 'application/pdf' : 'image/jpeg'));
        header('Content-Length: ' . filesize($abs));
        header('Content-Disposition: inline; filename="receipt-' . (int) $p['id'] . ($pdf ? '.pdf' : '.jpg') . '"');
        header('Cache-Control: private, no-store');
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; object-src 'self'");
        readfile($abs);
        exit;
    }

    // ------------------------------------------------------------------ shared

    /**
     * Validate the bank-transfer fields common to every payment form. On failure, goes back to $back
     * with the errors. Returns the columns to store.
     */
    private function validateTransfer(string $back, array $extraRules = [], array $extraLabels = []): array
    {
        $data = $_POST;
        $accounts = Payments::bankAccounts();
        $rules = [
            'sender_name'     => 'required|max:150',
            'sender_bank'     => 'max:120',
            'sender_account'  => 'max:60',
            'transaction_ref' => 'required|max:100',
            'transfer_date'   => 'required',
            'member_note'     => 'max:500',
        ] + $extraRules;
        if ($accounts) {
            $rules['bank_account_id'] = 'required|in:' . implode(',', array_column($accounts, 'id'));
        }
        $v = Validator::make($data, $rules, $extraLabels + [
            'sender_name' => 'Name of the account holder', 'sender_bank' => 'Your bank', 'sender_account' => 'Your account number',
            'transaction_ref' => 'Transaction ID / reference', 'transfer_date' => 'Transfer date', 'bank_account_id' => 'Account you paid into',
            'member_note' => 'Note',
        ]);

        $date = trim((string) ($data['transfer_date'] ?? ''));
        if ($date !== '') {
            $t = strtotime($date);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $t === false) {
                $v->addError('transfer_date', 'Please pick a valid date.');
            } elseif ($t > strtotime('tomorrow')) {
                $v->addError('transfer_date', 'The transfer date can’t be in the future.');
            } elseif ($t < strtotime('-1 year')) {
                $v->addError('transfer_date', 'This date is more than a year ago. Please contact us about older payments.');
            }
        }
        $ref = trim((string) ($data['transaction_ref'] ?? ''));
        if ($ref !== '' && DB::value("SELECT COUNT(*) FROM payments WHERE transaction_ref = ? AND status <> 'rejected'", [$ref]) > 0) {
            $v->addError('transaction_ref', 'A payment with this transaction ID has already been submitted.');
        }

        $receipt = null;
        if (!$v->fails() && !empty($_FILES['receipt']['name'])) {
            try {
                $receipt = Upload::receipt($_FILES['receipt']);
            } catch (\RuntimeException $ex) {
                $v->addError('receipt', $ex->getMessage());
            }
        }

        if ($v->fails()) {
            Session::withInput($data, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect($back);
        }

        $n = fn (string $k) => ($x = trim((string) ($data[$k] ?? ''))) === '' ? null : $x;
        return [
            'bank_account_id' => $accounts ? (int) $data['bank_account_id'] : null,
            'sender_name'     => trim((string) $data['sender_name']),
            'sender_bank'     => $n('sender_bank'),
            'sender_account'  => $n('sender_account'),
            'transaction_ref' => $ref,
            'transfer_date'   => $date,
            'receipt_path'    => $receipt,
            'member_note'     => $n('member_note'),
            'currency'        => 'BDT',
        ];
    }
}
