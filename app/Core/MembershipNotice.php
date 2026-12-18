<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Emails a member when their subscription status changes:
 *  - straight away, when an admin changes it by hand or approves a membership payment;
 *  - from the daily check (bin/membership-emails.php, run by cron), when time changes it:
 *    a General year ends (renewal due, grace period starts) or the grace period ends (expired).
 *
 * users.membership_notified_state holds the status we last told the member about, so each
 * change is emailed once. The first daily check only records everyone's status.
 */
final class MembershipNotice
{
    /** Status now, for an approved account. */
    public static function stateOf(array $u): string
    {
        return Membership::state($u);
    }

    /**
     * Call after changing a member's subscription. Sends the status email when the status differs
     * from $before (unless $send is false) and records it as told.
     * Returns the new status when it changed, otherwise null.
     */
    public static function afterChange(int $userId, string $before, bool $send = true): ?string
    {
        $u = DB::one('SELECT * FROM users WHERE id = ?', [$userId]);
        if (!$u) {
            return null;
        }
        $after = self::stateOf($u);
        self::record($userId, $after);
        if ($after === $before) {
            return null;
        }
        if ($send && $u['status'] === 'active') {
            self::send($u, $before, $after);
        }
        return $after;
    }

    /** Mark a status as told, without emailing. */
    public static function record(int $userId, string $state): void
    {
        DB::query('UPDATE users SET membership_notified_state = ? WHERE id = ?', [$state, $userId]);
    }

    /**
     * Daily check: email every approved member whose status changed since we last told them.
     * $limit caps the emails per run (shared hosts limit mail per hour); the rest go on the next run.
     * @return array{checked:int,recorded:int,emailed:int,left:int}
     */
    public static function runDaily(int $limit = 100, bool $dryRun = false): array
    {
        $out = ['checked' => 0, 'recorded' => 0, 'emailed' => 0, 'left' => 0];
        $rows = DB::all("SELECT * FROM users WHERE status = 'active' ORDER BY id");
        foreach ($rows as $u) {
            $out['checked']++;
            $now = self::stateOf($u);
            $told = $u['membership_notified_state'];
            if ($told === $now) {
                continue;
            }
            if ($told === null) {
                // First check for this account: just remember where they stand.
                if (!$dryRun) {
                    self::record((int) $u['id'], $now);
                }
                $out['recorded']++;
                continue;
            }
            if ($out['emailed'] >= $limit) {
                $out['left']++;
                continue;
            }
            if ($dryRun) {
                echo sprintf("  would email %s: %s -> %s\n", $u['email'], $told, $now);
            } else {
                self::send($u, $told, $now);
                self::record((int) $u['id'], $now);
            }
            $out['emailed']++;
        }
        if (!$dryRun) {
            Settings::set('membership_check_last_run', now());
        }
        return $out;
    }

    /** True when the daily check has not run in the last two days (shown on the admin dashboard). */
    public static function checkIsStale(): bool
    {
        $last = Settings::get('membership_check_last_run', '');
        return $last === '' || strtotime($last) < time() - 2 * 86400;
    }

    public static function subject(string $after): string
    {
        return match ($after) {
            Membership::LIFE    => 'You are now a Life member',
            Membership::ACTIVE  => 'Your General membership is active',
            Membership::GRACE   => 'Your membership is due for renewal',
            Membership::EXPIRED => 'Your membership has expired',
            default             => 'Your membership has ended',
        } . ': SUST Physics Alumni';
    }

    private static function send(array $u, string $before, string $after): void
    {
        $paidUntil = $u['membership_paid_until'] ? new \DateTimeImmutable($u['membership_paid_until']) : null;
        Mailer::send($u['email'], self::subject($after), 'membership_changed', [
            'name'      => $u['full_name'],
            'before'    => $before,
            'after'     => $after,
            'memberId'  => $u['member_id'] ?? null,
            'paidYear'  => $paidUntil ? (int) $paidUntil->format('Y') : null,
            'graceEnd'  => $paidUntil ? Membership::graceEnd($paidUntil)->format('j F Y') : null,
        ]);
        error_log(sprintf('[membership] emailed user %d: %s -> %s', $u['id'], $before, $after));
    }
}
