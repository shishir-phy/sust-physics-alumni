<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Membership rules (agreed with the association, Dec 2026):
 *  - Non-member: approved account, never subscribed. Home, about, news, donate, events (when the
 *             event is open to non-members, at the non-member fee).
 *  - General: Life, or General paid for the current calendar year (access continues until 31 Jan
 *             after the paid year ends: the grace period).
 *  - Expired: had General, now past the grace period. Treated as a non-member, with a "Renew" prompt.
 *  - EC:      a General or Life member linked to a current executive committee entry. Can post news and
 *             events and approve job posts.
 *  - Admin:   separate role (may be outside the EC). Full access to everything.
 */
final class Membership
{
    public const NON_MEMBER = 'nonmember';
    public const ACTIVE = 'active';
    public const GRACE = 'grace';     // year ended, still inside the grace period
    public const EXPIRED = 'expired';
    public const LIFE = 'life';

    private static array $ecCache = [];

    /** nonmember | active | grace | expired | life */
    public static function state(array $u, ?\DateTimeImmutable $today = null): string
    {
        if ($u['membership_type'] === 'life') {
            return self::LIFE;
        }
        if ($u['membership_type'] !== 'general' || empty($u['membership_paid_until'])) {
            return self::NON_MEMBER;
        }
        $today ??= new \DateTimeImmutable('today');
        $paidUntil = new \DateTimeImmutable($u['membership_paid_until']);
        if ($today <= $paidUntil) {
            return self::ACTIVE;
        }
        return $today <= self::graceEnd($paidUntil) ? self::GRACE : self::EXPIRED;
    }

    /** Last day of access for a General member: the grace day in the year after the paid year. */
    public static function graceEnd(\DateTimeImmutable $paidUntil): \DateTimeImmutable
    {
        $md = Settings::get('grace_until', '01-31');
        return new \DateTimeImmutable(((int) $paidUntil->format('Y') + 1) . '-' . $md);
    }

    /** Has a valid subscription (Life, General, or General in grace). */
    public static function isSubscribed(array $u): bool
    {
        return in_array(self::state($u), [self::LIFE, self::ACTIVE, self::GRACE], true);
    }

    /** Can use members-only areas: approved and subscribed, or an admin. */
    public static function hasMemberAccess(?array $u): bool
    {
        if (!$u || $u['status'] !== 'active') {
            return false;
        }
        return $u['role'] === 'admin' || self::isSubscribed($u);
    }

    /** On the current executive committee and subscribed. */
    public static function isEC(?array $u): bool
    {
        if (!$u || $u['status'] !== 'active' || !self::isSubscribed($u)) {
            return false;
        }
        $id = (int) $u['id'];
        if (!array_key_exists($id, self::$ecCache)) {
            self::$ecCache[$id] = (bool) DB::value(
                "SELECT COUNT(*) FROM committee_members m JOIN committees c ON c.id = m.committee_id
                 WHERE m.user_id = ? AND c.status = 'current' AND m.is_ec = 1 AND m.served_until IS NULL", [$id]
            );
        }
        return self::$ecCache[$id];
    }

    /** May post news/events and approve jobs. */
    public static function canManageContent(?array $u): bool
    {
        return $u !== null && $u['status'] === 'active' && ($u['role'] === 'admin' || self::isEC($u));
    }

    /** Short label for badges, e.g. "Life member". */
    public static function label(array $u): string
    {
        $base = match (self::state($u)) {
            self::LIFE    => 'Life member',
            self::ACTIVE  => 'General member',
            self::GRACE   => 'General member (renewal due)',
            self::EXPIRED => 'Expired',
            default       => 'Non-member',
        };
        return self::isEC($u) ? 'EC member · ' . $base : $base;
    }

    /** The first calendar year a new annual payment made today should cover. */
    public static function coverageStartYear(?\DateTimeImmutable $today = null): int
    {
        $today ??= new \DateTimeImmutable('today');
        $year = (int) $today->format('Y');
        $cutoff = new \DateTimeImmutable($year . '-' . Settings::get('next_year_from', '11-01'));
        return $today >= $cutoff ? $year + 1 : $year;
    }

    /**
     * Years an annual payment of $years would cover for this member, continuing from what is already paid.
     * @return array{0:int,1:int} [from, to]
     */
    public static function annualCoverage(array $u, int $years, ?\DateTimeImmutable $today = null): array
    {
        $start = self::coverageStartYear($today);
        if ($u['membership_type'] === 'general' && !empty($u['membership_paid_until'])) {
            $start = max($start, (int) substr($u['membership_paid_until'], 0, 4) + 1);
        }
        return [$start, $start + max(1, $years) - 1];
    }

    /** Record an approved annual payment. Returns [from, to]. Does nothing to Life members. */
    public static function applyAnnual(int $userId, int $years): array
    {
        $u = DB::one('SELECT * FROM users WHERE id = ?', [$userId]);
        if (!$u || $u['membership_type'] === 'life') {
            return [0, 0];
        }
        [$from, $to] = self::annualCoverage($u, $years);
        DB::update('users', [
            'membership_type'       => 'general',
            'membership_paid_until' => $to . '-12-31',
            'membership_since'      => $u['membership_since'] ?? date('Y-m-d'),
            'updated_at'            => now(),
        ], 'id = :id', ['id' => $userId]);
        return [$from, $to];
    }

    public static function applyLife(int $userId): void
    {
        DB::update('users', [
            'membership_type'       => 'life',
            'membership_paid_until' => null,
            'membership_since'      => date('Y-m-d'),
            'updated_at'            => now(),
        ], 'id = :id', ['id' => $userId]);
    }

    /** SQL condition (on alias $a) for "has a valid subscription today", matching state(). */
    public static function subscribedSql(string $a = 'u'): string
    {
        $md = preg_replace('/[^0-9-]/', '', Settings::get('grace_until', '01-31'));
        return "($a.membership_type = 'life' OR ($a.membership_type = 'general' AND $a.membership_paid_until IS NOT NULL"
            . " AND CURDATE() <= STR_TO_DATE(CONCAT(YEAR($a.membership_paid_until) + 1, '-$md'), '%Y-%m-%d')))";
    }
}
