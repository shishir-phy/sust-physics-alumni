<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Membership;
use App\Core\Places;
use App\Core\View;

/** Alumni directory: lists every approved alumnus who hasn't opted out. Only subscribed members can open it. */
final class DirectoryController
{
    public function index(): void
    {
        $f = [
            'q'          => trim((string) input('q', '')),
            'session'    => trim((string) input('session', '')),
            'country'    => trim((string) input('country', '')),
            'profession' => trim((string) input('profession', '')),
            'degree'     => trim((string) input('degree', '')),
        ];
        $where = ["status = 'active'", 'show_in_directory = 1'];
        $params = [];
        if ($f['q'] !== '') {
            $where[] = '(full_name LIKE ? OR organization LIKE ? OR designation LIKE ? OR city LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like, $like);
        }
        foreach (['session', 'country', 'profession', 'degree'] as $col) {
            if ($f[$col] !== '') {
                $where[] = "$col = ?";
                $params[] = $f[$col];
            }
        }
        $sqlWhere = 'WHERE ' . implode(' AND ', $where);
        $p = paginate((int) DB::value("SELECT COUNT(*) FROM users $sqlWhere", $params), 24);
        $people = DB::all(
            "SELECT id, full_name, session, degree, country, city, organization, designation, photo, membership_type
             FROM users $sqlWhere ORDER BY session, full_name LIMIT {$p['limit']} OFFSET {$p['offset']}",
            $params
        );

        $options = [
            'sessions'  => DB::all("SELECT session, COUNT(*) n FROM users WHERE status = 'active' AND show_in_directory = 1 GROUP BY session ORDER BY session DESC"),
            'countries' => DB::all("SELECT country, COUNT(*) n FROM users WHERE status = 'active' AND show_in_directory = 1 AND country IS NOT NULL GROUP BY country ORDER BY country"),
        ];
        view('directory/index', ['title' => 'Alumni directory', 'people' => $people, 'f' => $f, 'p' => $p, 'options' => $options, 'map' => self::mapPoints()]);
    }

    /**
     * Members grouped by place for the map: city inside Bangladesh, country elsewhere.
     * Only people listed in the directory who haven't turned the map off.
     * @return array{points: list<array>, people: int, countries: int}
     */
    public static function mapPoints(): array
    {
        $rows = DB::all("SELECT id, full_name, session, country, city FROM users
            WHERE status = 'active' AND show_in_directory = 1 AND show_on_map = 1 AND country IS NOT NULL ORDER BY full_name");
        $points = [];
        $countries = [];
        $people = 0;
        foreach ($rows as $r) {
            $loc = Places::locate($r['country'], $r['city']);
            if (!$loc) {
                continue;
            }
            [$lat, $lng, $label] = $loc;
            $countries[str_contains($label, 'Bangladesh') ? 'Bangladesh' : $label] = true;
            $people++;
            $points[$label] ??= ['lat' => $lat, 'lng' => $lng, 'label' => $label, 'count' => 0, 'people' => []];
            $points[$label]['count']++;
            if (count($points[$label]['people']) < 30) {
                $points[$label]['people'][] = ['id' => (int) $r['id'], 'url' => url('/directory/' . $r['id']), 'name' => $r['full_name'], 'session' => $r['session']];
            }
        }
        return ['points' => array_values($points), 'people' => $people, 'countries' => count($countries)];
    }

    public function show(string $id): void
    {
        $person = DB::one("SELECT * FROM users WHERE id = ? AND status = 'active' AND show_in_directory = 1", [(int) $id]) ?? abort(404);
        $committee = DB::all("SELECT m.position, c.term, c.slug FROM committee_members m JOIN committees c ON c.id = m.committee_id
                               WHERE m.user_id = ? AND c.status <> 'draft' ORDER BY c.status = 'current' DESC, c.term DESC", [$person['id']]);
        view('directory/show', ['title' => $person['full_name'], 'person' => $person, 'committee' => $committee]);
    }

    /**
     * Profile card shown in the popup when a member's name is clicked (HTML fragment, no layout).
     *  - admins see anyone, with a link to the admin page;
     *  - members see what the directory page shows, for people listed in the directory;
     *  - anyone else sees a short public card, only for people on a published committee or the advisers list
     *    (they are already shown publicly on the committee page).
     */
    public function card(string $id): void
    {
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex');
        $viewer = Auth::user();
        $isAdmin = Auth::hasRole('admin');
        $isMember = Membership::hasMemberAccess($viewer);
        $person = DB::one('SELECT * FROM users WHERE id = ?', [(int) $id]);

        $committee = $person ? DB::all("SELECT m.position, c.term, c.slug, c.status = 'current' AND m.served_until IS NULL AS serving
                FROM committee_members m JOIN committees c ON c.id = m.committee_id
                WHERE m.user_id = ? AND c.status <> 'draft' ORDER BY c.status = 'current' DESC, c.term DESC", [$person['id']]) : [];
        $adviser = $person ? DB::value('SELECT title FROM advisers WHERE user_id = ? LIMIT 1', [$person['id']]) : null;

        if ($person && $isAdmin) {
            $level = 'admin';
        } elseif ($person && $person['status'] === 'active' && $isMember) {
            $level = $person['show_in_directory'] ? 'full' : 'hidden';
        } elseif ($person && $person['status'] === 'active' && ($committee || $adviser !== null)) {
            $level = 'public';
        } else {
            http_response_code($person ? 403 : 404);
            $level = 'none';
        }
        View::render('directory/card', [
            'person' => $level === 'none' ? null : $person, 'level' => $level, 'committee' => $committee,
            'adviser' => $adviser, 'viewer' => $viewer, 'isSelf' => $person && $viewer && (int) $viewer['id'] === (int) $person['id'],
        ], null);
    }
}
