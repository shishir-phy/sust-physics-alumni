<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Member IDs: LM-YYYY-NNNN (Life) and GM-YYYY-NNNN (General).
 * YYYY is the year the membership started; NNNN restarts at 0001 each year for each type.
 * Only subscribed members get one. Expired members keep theirs. Upgrading General -> Life
 * gives a new LM ID; the old GM ID stays in member_ids as history (ended_at set).
 */
final class MemberId
{
    public const PATTERN = '/^(LM|GM)-(\d{4})-(\d{4,5})$/';

    public static function prefixFor(string $type): string
    {
        return $type === 'life' ? 'LM' : 'GM';
    }

    /** Does a member of $type (general|life) need a new ID? */
    public static function needsNew(array $u, string $type): bool
    {
        if (!in_array($type, ['general', 'life'], true)) {
            return false;
        }
        $id = (string) ($u['member_id'] ?? '');
        if ($id === '') {
            return true;
        }
        // A General member upgrading to Life gets an LM ID. A Life member never goes back to GM automatically.
        return $type === 'life' && !str_starts_with($id, 'LM-');
    }

    /** Next free ID for $type in $year, e.g. GM-2027-0004. */
    public static function suggest(string $type, int $year): string
    {
        $prefix = self::prefixFor($type);
        $max = (int) DB::value(
            'SELECT COALESCE(MAX(seq), 0) FROM member_ids WHERE member_id LIKE ? AND year = ?',
            [$prefix . '-%', $year]
        );
        return sprintf('%s-%04d-%04d', $prefix, $year, $max + 1);
    }

    /** Normalise and check an ID typed by an admin. Returns [id, year, seq] or throws. */
    public static function parse(string $id, string $type): array
    {
        $id = strtoupper(trim($id));
        if (!preg_match(self::PATTERN, $id, $m)) {
            throw new MemberIdException('Member ID must look like LM-2024-0001 or GM-2026-0003.');
        }
        if ($m[1] !== self::prefixFor($type)) {
            throw new MemberIdException(($type === 'life' ? 'Life' : 'General') . ' member IDs start with ' . self::prefixFor($type) . '-.');
        }
        $year = (int) $m[2];
        if ($year < 1990 || $year > (int) date('Y') + 1) {
            throw new MemberIdException('The year in the member ID looks wrong.');
        }
        return [$id, $year, (int) $m[3]];
    }

    public static function isTaken(string $id, ?int $exceptRowId = null): bool
    {
        return (bool) DB::value(
            'SELECT COUNT(*) FROM member_ids WHERE member_id = ?' . ($exceptRowId ? ' AND id <> ' . (int) $exceptRowId : ''),
            [$id]
        );
    }

    /**
     * Give a member a new ID (first subscription, or General -> Life). Ends their previous one.
     * $id null = use the suggestion for $year.
     */
    public static function assign(int $userId, string $type, ?string $id, int $year, ?int $adminId): string
    {
        $id = ($id === null || trim($id) === '') ? self::suggest($type, $year) : $id;
        [$id, $y, $seq] = self::parse($id, $type);
        if (self::isTaken($id)) {
            throw new MemberIdException("Member ID $id is already used by someone else.");
        }
        DB::query('UPDATE member_ids SET ended_at = NOW() WHERE user_id = ? AND ended_at IS NULL', [$userId]);
        DB::insert('member_ids', [
            'user_id' => $userId, 'member_id' => $id, 'member_type' => $type, 'year' => $y, 'seq' => $seq,
            'assigned_by' => $adminId, 'assigned_at' => now(),
        ]);
        DB::update('users', ['member_id' => $id, 'updated_at' => now()], 'id = :id', ['id' => $userId]);
        return $id;
    }

    /** Correct the current ID (a typo, or an older number from before this site). Not kept as history. */
    public static function change(int $userId, string $newId, ?int $adminId): string
    {
        $u = DB::one('SELECT * FROM users WHERE id = ?', [$userId]) ?? throw new MemberIdException('Member not found.');
        $type = $u['membership_type'] === 'life' ? 'life' : 'general';
        if (empty($u['member_id'])) {
            if ($u['membership_type'] === 'none' && !self::history($userId)) {
                throw new MemberIdException('Only members with a subscription get a member ID.');
            }
            return self::assign($userId, $type, $newId, (int) date('Y'), $adminId);
        }
        // Keep the type of the ID they have (an expired General member keeps GM).
        $type = str_starts_with($u['member_id'], 'LM-') ? 'life' : 'general';
        [$id, $y, $seq] = self::parse($newId, $type);
        $row = DB::one('SELECT * FROM member_ids WHERE user_id = ? AND member_id = ?', [$userId, $u['member_id']]);
        if (self::isTaken($id, $row ? (int) $row['id'] : null)) {
            throw new MemberIdException("Member ID $id is already used by someone else.");
        }
        if ($row) {
            DB::update('member_ids', ['member_id' => $id, 'year' => $y, 'seq' => $seq, 'assigned_by' => $adminId], 'id = :id', ['id' => $row['id']]);
        } else {
            DB::insert('member_ids', [
                'user_id' => $userId, 'member_id' => $id, 'member_type' => $type, 'year' => $y, 'seq' => $seq,
                'assigned_by' => $adminId, 'assigned_at' => now(),
            ]);
        }
        DB::update('users', ['member_id' => $id, 'updated_at' => now()], 'id = :id', ['id' => $userId]);
        error_log(sprintf('[member-id] admin %d changed user %d from %s to %s', $adminId, $userId, $u['member_id'], $id));
        return $id;
    }

    public static function history(int $userId): array
    {
        return DB::all('SELECT * FROM member_ids WHERE user_id = ? ORDER BY assigned_at, id', [$userId]);
    }

    /** Year a new membership starts, for the suggestion: first covered year for General, this year for Life. */
    public static function startYear(array $u, string $type, ?int $coversFrom = null): int
    {
        if ($type === 'general' && $coversFrom) {
            return $coversFrom;
        }
        return (int) date('Y');
    }

    /** Members with a subscription (current or lapsed) but no ID yet, e.g. from before member IDs existed. */
    public static function missingCount(): int
    {
        return (int) DB::value("SELECT COUNT(*) FROM users WHERE membership_type <> 'none' AND member_id IS NULL");
    }

    /** Give every member in missingCount() the next ID, oldest membership first. Returns how many. */
    public static function backfill(?int $adminId): int
    {
        $rows = DB::all("SELECT * FROM users WHERE membership_type <> 'none' AND member_id IS NULL ORDER BY membership_since IS NULL, membership_since, id");
        foreach ($rows as $u) {
            $year = $u['membership_since'] ? (int) substr($u['membership_since'], 0, 4) : (int) date('Y');
            self::assign((int) $u['id'], $u['membership_type'], null, $year, $adminId);
        }
        return count($rows);
    }
}
