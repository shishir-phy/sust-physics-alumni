<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Executive committees. Each committee has a term (e.g. "2026-27"), a status
 * (draft while being prepared, current, or past) and its people. A person's row
 * keeps the post title as it was, so editing the standard list of posts never
 * rewrites history. served_until is set when someone leaves mid-term.
 */
final class Committee
{
    public static function current(): ?array
    {
        return DB::one("SELECT * FROM committees WHERE status = 'current' ORDER BY starts_on DESC, id DESC LIMIT 1");
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT * FROM committees WHERE id = ?', [$id]);
    }

    public static function bySlug(string $slug): ?array
    {
        return DB::one("SELECT * FROM committees WHERE slug = ? AND status <> 'draft'", [$slug]);
    }

    /** Past committees, newest first, with their size and president (if any). */
    public static function past(): array
    {
        return DB::all("SELECT c.*,
                (SELECT COUNT(*) FROM committee_members m WHERE m.committee_id = c.id) AS people,
                (SELECT m.name FROM committee_members m WHERE m.committee_id = c.id ORDER BY m.sort_order, m.id LIMIT 1) AS lead_name,
                (SELECT m.position FROM committee_members m WHERE m.committee_id = c.id ORDER BY m.sort_order, m.id LIMIT 1) AS lead_position
            FROM committees c WHERE c.status = 'past' ORDER BY c.term DESC, c.id DESC");
    }

    /** People of a committee with their account details; $activeOnly leaves out those who left mid-term. */
    public static function people(int $committeeId, bool $activeOnly = false): array
    {
        return DB::all('SELECT m.*, u.photo AS user_photo, u.organization, u.designation, u.full_name AS user_name,
                               u.email AS user_email, u.session AS user_session, u.phone AS user_phone, u.show_email, u.show_phone, u.membership_type, u.membership_paid_until
                        FROM committee_members m LEFT JOIN users u ON u.id = m.user_id
                        WHERE m.committee_id = ?' . ($activeOnly ? ' AND m.served_until IS NULL' : '') . '
                        ORDER BY m.served_until IS NOT NULL, m.sort_order, m.id', [$committeeId]);
    }

    /** The standard list of posts, in order. */
    public static function positions(): array
    {
        return DB::all('SELECT * FROM committee_positions ORDER BY sort_order, id');
    }

    /** "2026-27" -> "2026-27"; anything else -> a safe address part. */
    public static function slugify(string $term): string
    {
        $s = strtolower(trim($term));
        $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
        return trim($s, '-') ?: 'committee';
    }

    /** The term after "2026-27" is "2028-29" (two-year terms). */
    public static function nextTerm(?string $term): string
    {
        if ($term && preg_match('/^(\d{4})\s*[-–]\s*(\d{2,4})$/', $term, $m)) {
            $start = (int) $m[1] + 2;
        } else {
            $start = (int) date('Y');
        }
        return $start . '-' . substr((string) ($start + 1), -2);
    }

    /** Default dates for a term like 2026-27: 1 Jan 2026 to 31 Dec 2027. */
    public static function termDates(string $term): array
    {
        if (preg_match('/^(\d{4})\s*[-–]\s*(\d{2,4})$/', $term, $m)) {
            $end = strlen($m[2]) === 2 ? (int) (substr($m[1], 0, 2) . $m[2]) : (int) $m[2];
            return [$m[1] . '-01-01', $end . '-12-31'];
        }
        return [null, null];
    }

    /** Public contact details: from the profile (only if the member shows them), else as typed for people without an account. */
    public static function contact(array $p): array
    {
        if (!empty($p['user_id'])) {
            return [
                'session' => $p['user_session'] ?? null,
                'email'   => !empty($p['show_email']) ? ($p['user_email'] ?? null) : null,
                'phone'   => !empty($p['show_phone']) ? ($p['user_phone'] ?? null) : null,
            ];
        }
        return ['session' => $p['session'] ?? null, 'email' => $p['email'] ?? null, 'phone' => $p['phone'] ?? null];
    }

    /** Photo to show for a person: committee photo, else profile photo. */
    public static function photo(array $p): ?string
    {
        return $p['photo'] ?: ($p['user_photo'] ?? null);
    }
}
