<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;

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
        view('directory/index', ['title' => 'Alumni directory', 'people' => $people, 'f' => $f, 'p' => $p, 'options' => $options]);
    }

    public function show(string $id): void
    {
        $person = DB::one("SELECT * FROM users WHERE id = ? AND status = 'active' AND show_in_directory = 1", [(int) $id]) ?? abort(404);
        $committee = DB::all('SELECT position, term FROM committee_members WHERE user_id = ? ORDER BY is_current DESC, term DESC', [$person['id']]);
        view('directory/show', ['title' => $person['full_name'], 'person' => $person, 'committee' => $committee]);
    }
}
