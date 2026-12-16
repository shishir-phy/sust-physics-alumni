<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Places;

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
                $points[$label]['people'][] = ['url' => url('/directory/' . $r['id']), 'name' => $r['full_name'], 'session' => $r['session']];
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
}
