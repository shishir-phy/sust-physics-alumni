<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Committee;
use App\Core\DB;
use App\Core\Membership;
use App\Core\Session;
use App\Core\Upload;
use App\Core\Validator;

/**
 * Executive committees: the current one, past ones (each with its own page) and
 * drafts that the admin prepares before starting the next term.
 */
final class CommitteeController
{
    // ------------------------------------------------------------------ public

    public function index(): void
    {
        // Old links used ?term=...: send them to the committee's own page.
        if (($term = (string) input('term', '')) !== '') {
            $c = DB::one("SELECT slug FROM committees WHERE term = ? AND status <> 'draft'", [$term]);
            if ($c) {
                redirect('/committee/' . $c['slug']);
            }
        }
        $current = Committee::current();
        view('committee/index', [
            'title'     => 'Executive committee',
            'committee' => $current,
            'people'    => $current ? Committee::people((int) $current['id']) : [],
            'past'      => Committee::past(),
        ]);
    }

    public function show(string $slug): void
    {
        $c = Committee::bySlug($slug) ?? abort(404);
        if ($c['status'] === 'current') {
            redirect('/committee');
        }
        view('committee/show', [
            'title'     => 'Executive committee ' . $c['term'],
            'committee' => $c,
            'people'    => Committee::people((int) $c['id']),
            'past'      => Committee::past(),
        ]);
    }

    // ------------------------------------------------------------------ admin: committees

    public function adminIndex(): void
    {
        $rows = DB::all("SELECT c.*,
                (SELECT COUNT(*) FROM committee_members m WHERE m.committee_id = c.id AND m.served_until IS NULL) AS people
            FROM committees c ORDER BY FIELD(c.status, 'current', 'draft', 'past'), c.term DESC, c.id DESC");
        view('admin/committee/index', ['title' => 'Committees', 'rows' => $rows, 'current' => Committee::current()], 'layouts/admin');
    }

    public function create(): void
    {
        $past = input('past') === '1';
        $current = Committee::current();
        $term = $past ? '' : Committee::nextTerm($current['term'] ?? null);
        [$from, $to] = $term ? Committee::termDates($term) : [null, null];
        view('admin/committee/form', ['title' => $past ? 'Add a past committee' : 'Prepare the next committee', 'row' => [
            'id' => null, 'term' => $term, 'status' => $past ? 'past' : 'draft', 'starts_on' => $from, 'ends_on' => $to,
            'photo' => null, 'notes' => '',
        ]], 'layouts/admin');
    }

    public function store(): void
    {
        $this->saveCommittee(null);
    }

    public function manage(string $id): void
    {
        $c = Committee::find((int) $id) ?? abort(404);
        $people = Committee::people((int) $c['id']);
        $filled = array_map(fn ($p) => mb_strtolower($p['position']), array_filter($people, fn ($p) => $p['served_until'] === null));
        $empty = array_values(array_filter(Committee::positions(), fn ($p) => !in_array(mb_strtolower($p['title']), $filled, true)));
        view('admin/committee/manage', [
            'title' => 'Committee ' . $c['term'], 'c' => $c, 'people' => $people, 'empty' => $empty,
        ], 'layouts/admin');
    }

    public function update(string $id): void
    {
        $c = Committee::find((int) $id) ?? abort(404);
        $this->saveCommittee($c);
    }

    /** Start this (draft) committee: the current one becomes past. */
    public function activate(string $id): void
    {
        $c = Committee::find((int) $id) ?? abort(404);
        if ($c['status'] !== 'draft') {
            flash('error', 'Only a committee that is being prepared can be started.');
            redirect('/admin/committee/' . $c['id']);
        }
        $pdo = DB::pdo();
        $pdo->beginTransaction();
        $old = Committee::current();
        DB::query("UPDATE committees SET status = 'past', updated_at = NOW() WHERE status = 'current'");
        if ($old && empty($old['ends_on'])) {
            DB::query('UPDATE committees SET ends_on = ? WHERE id = ?', [date('Y-m-d', strtotime('yesterday')), $old['id']]);
        }
        DB::query("UPDATE committees SET status = 'current', starts_on = COALESCE(starts_on, CURDATE()), updated_at = NOW() WHERE id = ?", [$c['id']]);
        $pdo->commit();
        flash('success', 'The ' . $c['term'] . ' committee is now the current committee' . ($old ? ', and ' . $old['term'] . ' has moved to past committees' : '') . '. Its members with an active subscription have EC access.');
        redirect('/admin/committee/' . $c['id']);
    }

    public function delete(string $id): void
    {
        $c = Committee::find((int) $id) ?? abort(404);
        if ($c['status'] === 'current') {
            flash('error', 'The current committee can’t be deleted. Start the next committee first.');
            redirect('/admin/committee/' . $c['id']);
        }
        foreach (DB::all('SELECT photo FROM committee_members WHERE committee_id = ?', [$c['id']]) as $p) {
            Upload::delete($p['photo']);
        }
        Upload::delete($c['photo']);
        DB::query('DELETE FROM committees WHERE id = ?', [$c['id']]);
        flash('success', 'The ' . $c['term'] . ' committee was deleted.');
        redirect('/admin/committee');
    }

    private function saveCommittee(?array $existing): void
    {
        $data = $_POST;
        $v = Validator::make($data, [
            'term'  => 'required|max:20',
            'notes' => 'max:5000',
        ], ['term' => 'Term']);
        $term = trim((string) ($data['term'] ?? ''));
        $slug = Committee::slugify($term);
        if ($term !== '' && DB::value('SELECT COUNT(*) FROM committees WHERE (term = ? OR slug = ?) AND id <> ?', [$term, $slug, $existing['id'] ?? 0])) {
            $v->addError('term', 'There is already a committee for this term.');
        }
        $dates = [];
        foreach (['starts_on', 'ends_on'] as $k) {
            $d = trim((string) ($data[$k] ?? ''));
            if ($d !== '' && !self::validDate($d)) {
                $v->addError($k, 'Please enter a valid date.');
            }
            $dates[$k] = $d === '' ? null : $d;
        }
        if ($dates['starts_on'] && $dates['ends_on'] && $dates['ends_on'] < $dates['starts_on']) {
            $v->addError('ends_on', 'The end date is before the start date.');
        }
        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            try {
                $photo = Upload::image($_FILES['photo'], 'committee', 2000);
            } catch (\RuntimeException $ex) {
                $v->addError('photo', $ex->getMessage());
            }
        }
        $back = $existing ? '/admin/committee/' . $existing['id'] . '/edit' : '/admin/committee/new' . (($data['status'] ?? '') === 'past' ? '?past=1' : '');
        if ($v->fails()) {
            Upload::delete($photo);
            Session::withInput($data, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect($back);
        }

        $row = ['term' => $term, 'slug' => $slug, 'starts_on' => $dates['starts_on'], 'ends_on' => $dates['ends_on'],
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null, 'updated_at' => now()];
        if ($photo !== null) {
            $row['photo'] = $photo;
            if ($existing) {
                Upload::delete($existing['photo']);
            }
        } elseif ($existing && !empty($data['remove_photo'])) {
            Upload::delete($existing['photo']);
            $row['photo'] = null;
        }
        if ($existing) {
            DB::update('committees', $row, 'id = :id', ['id' => $existing['id']]);
            // Keep the old text column in step (older code and exports read it).
            DB::query('UPDATE committee_members SET term = ? WHERE committee_id = ?', [$term, $existing['id']]);
            $id = (int) $existing['id'];
        } else {
            $status = ($data['status'] ?? '') === 'past' ? 'past' : 'draft';
            $id = (int) DB::insert('committees', $row + ['status' => $status, 'created_at' => now()]);
        }
        flash('success', 'Saved the ' . $term . ' committee.');
        redirect('/admin/committee/' . $id);
    }

    public function edit(string $id): void
    {
        $c = Committee::find((int) $id) ?? abort(404);
        view('admin/committee/form', ['title' => 'Edit committee ' . $c['term'], 'row' => $c], 'layouts/admin');
    }

    // ------------------------------------------------------------------ admin: posts and people

    public function personForm(string $id): void
    {
        $c = Committee::find((int) $id) ?? abort(404);
        $replaces = null;
        if ($r = (int) input('replaces', 0)) {
            $replaces = DB::one('SELECT * FROM committee_members WHERE id = ? AND committee_id = ? AND served_until IS NULL', [$r, $c['id']]);
        }
        $pos = (string) input('position', $replaces['position'] ?? '');
        $isEc = 1;
        foreach (Committee::positions() as $p) {
            if (mb_strtolower($p['title']) === mb_strtolower($pos)) {
                $isEc = (int) $p['is_ec'];
            }
        }
        $this->personView($c, [
            'id' => null, 'user_id' => $replaces ? null : null, 'name' => '', 'position' => $pos, 'is_ec' => $replaces['is_ec'] ?? $isEc,
            'session' => '', 'email' => '', 'phone' => '', 'photo' => null, 'served_from' => $replaces ? date('Y-m-d') : null,
            'served_until' => null, 'left_note' => '', 'sort_order' => $replaces['sort_order'] ?? null,
        ], $replaces);
    }

    public function personEdit(string $mid): void
    {
        $m = DB::one('SELECT * FROM committee_members WHERE id = ?', [(int) $mid]) ?? abort(404);
        $c = Committee::find((int) $m['committee_id']) ?? abort(404);
        $this->personView($c, $m, null);
    }

    public function personStore(string $id): void
    {
        $c = Committee::find((int) $id) ?? abort(404);
        $this->savePerson($c, null);
    }

    public function personUpdate(string $mid): void
    {
        $m = DB::one('SELECT * FROM committee_members WHERE id = ?', [(int) $mid]) ?? abort(404);
        $c = Committee::find((int) $m['committee_id']) ?? abort(404);
        $this->savePerson($c, $m);
    }

    public function personDelete(string $mid): void
    {
        $m = DB::one('SELECT * FROM committee_members WHERE id = ?', [(int) $mid]) ?? abort(404);
        Upload::delete($m['photo']);
        DB::query('DELETE FROM committee_members WHERE id = ?', [$m['id']]);
        flash('success', $m['name'] . ' was removed from this committee. (To keep the record of someone who left, edit them and set the date they left instead.)');
        redirect('/admin/committee/' . $m['committee_id']);
    }

    private function personView(array $c, array $row, ?array $replaces): void
    {
        // Current and upcoming committees: subscribed members only. Past ones: any approved account, or just a name.
        $pastOnly = $c['status'] === 'past';
        $members = DB::all("SELECT u.id, u.full_name, u.session, u.email, u.member_id FROM users u
                            WHERE u.status = 'active'" . ($pastOnly ? '' : ' AND ' . Membership::subscribedSql('u')) . '
                            ORDER BY u.full_name');
        view('admin/committee/person', [
            'title' => ($row['id'] ? 'Edit ' . $row['name'] : ($replaces ? 'Replace ' . $replaces['name'] : 'Add to committee')) . ' · ' . $c['term'],
            'c' => $c, 'row' => $row, 'replaces' => $replaces, 'members' => $members, 'positions' => Committee::positions(),
            'allowName' => $pastOnly,
        ], 'layouts/admin');
    }

    private function savePerson(array $c, ?array $existing): void
    {
        $data = $_POST;
        $v = Validator::make($data, [
            'position'  => 'required|max:100',
            'name'      => 'max:150',
            'session'   => 'max:20',
            'email'     => 'email|max:190',
            'phone'     => 'max:30',
            'left_note' => 'max:150',
        ], ['position' => 'Post', 'left_note' => 'Note']);

        $pastOnly = $c['status'] === 'past';
        $userId = (int) ($data['user_id'] ?? 0) ?: null;
        $user = null;
        if ($userId) {
            $user = DB::one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$userId]);
            if (!$user) {
                $v->addError('user_id', 'Please choose a member from the list.');
            } elseif (!$pastOnly && !Membership::isSubscribed($user) && (int) ($existing['user_id'] ?? 0) !== $userId) {
                $v->addError('user_id', 'Only members with an active subscription can be added to this committee.');
            }
        }
        $name = trim((string) ($data['name'] ?? ''));
        if (!$userId && !$pastOnly) {
            $v->addError('user_id', 'Please choose a subscribed member.');
        } elseif (!$userId && $name === '') {
            $v->addError('name', 'Choose a member, or type a name for someone without an account.');
        }

        $from = trim((string) ($data['served_from'] ?? ''));
        $until = trim((string) ($data['served_until'] ?? ''));
        foreach (['served_from' => $from, 'served_until' => $until] as $k => $d) {
            if ($d !== '' && !self::validDate($d)) {
                $v->addError($k, 'Please enter a valid date.');
            }
        }
        if ($from !== '' && $until !== '' && $until < $from) {
            $v->addError('served_until', 'This is before the date they started.');
        }

        // One post per person in a committee.
        if ($userId && $until === '' && DB::value(
            'SELECT COUNT(*) FROM committee_members WHERE committee_id = ? AND user_id = ? AND served_until IS NULL AND id <> ?',
            [$c['id'], $userId, $existing['id'] ?? 0]
        )) {
            $v->addError('user_id', 'This member already holds a post in this committee.');
        }

        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            try {
                $photo = Upload::image($_FILES['photo'], 'committee', 600);
            } catch (\RuntimeException $ex) {
                $v->addError('photo', $ex->getMessage());
            }
        }

        $replaces = null;
        if (!$existing && ($r = (int) ($data['replaces'] ?? 0))) {
            $replaces = DB::one('SELECT * FROM committee_members WHERE id = ? AND committee_id = ? AND served_until IS NULL', [$r, $c['id']]);
        }

        $back = $existing ? '/admin/committee/people/' . $existing['id'] . '/edit'
            : '/admin/committee/' . $c['id'] . '/people/new' . ($replaces ? '?replaces=' . $replaces['id'] : '');
        if ($v->fails()) {
            Upload::delete($photo);
            Session::withInput($data, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect($back);
        }

        $position = trim((string) $data['position']);
        $sort = trim((string) ($data['sort_order'] ?? ''));
        if ($sort === '') {
            $sort = DB::value('SELECT sort_order FROM committee_positions WHERE title = ? LIMIT 1', [$position])
                ?? ((int) DB::value('SELECT COALESCE(MAX(sort_order), 0) FROM committee_members WHERE committee_id = ?', [$c['id']]) + 10);
        }
        $n = fn (string $k) => ($x = trim((string) ($data[$k] ?? ''))) === '' ? null : $x;
        $row = [
            'committee_id' => $c['id'],
            'term'         => $c['term'],
            'is_current'   => 0,
            'user_id'      => $userId,
            'name'         => $user ? $user['full_name'] : $name,
            'position'     => $position,
            'is_ec'        => empty($data['is_ec']) ? 0 : 1,
            'session'      => $n('session') ?? ($user['session'] ?? null),
            'email'        => $n('email'),
            'phone'        => $n('phone'),
            'sort_order'   => (int) $sort,
            'served_from'  => $from ?: null,
            'served_until' => $until ?: null,
            'left_note'    => $until ? $n('left_note') : null,
        ];
        if ($photo !== null) {
            $row['photo'] = $photo;
            if ($existing) {
                Upload::delete($existing['photo']);
            }
        } elseif ($existing && !empty($data['remove_photo'])) {
            Upload::delete($existing['photo']);
            $row['photo'] = null;
        }

        if ($existing) {
            DB::update('committee_members', $row, 'id = :id', ['id' => $existing['id']]);
        } else {
            DB::insert('committee_members', $row + ['created_at' => now()]);
            if ($replaces) {
                $endOld = $from !== '' ? date('Y-m-d', strtotime($from . ' -1 day')) : date('Y-m-d');
                DB::update('committee_members', [
                    'served_until' => $endOld,
                    'left_note'    => $n('replaced_note') ?? 'Replaced by ' . $row['name'],
                ], 'id = :id', ['id' => $replaces['id']]);
            }
        }
        flash('success', 'Saved ' . $row['name'] . ' as ' . $position . '.');
        redirect('/admin/committee/' . $c['id']);
    }

    // ------------------------------------------------------------------ admin: standard list of posts

    public function positions(): void
    {
        view('admin/committee/positions', ['title' => 'Committee posts', 'rows' => Committee::positions()], 'layouts/admin');
    }

    public function savePositions(): void
    {
        $rows = (array) ($_POST['pos'] ?? []);
        foreach ($rows as $id => $p) {
            $id = (int) $id;
            $title = trim((string) ($p['title'] ?? ''));
            if (!empty($p['delete']) || $title === '') {
                DB::query('DELETE FROM committee_positions WHERE id = ?', [$id]);
                continue;
            }
            DB::update('committee_positions', [
                'title' => mb_substr($title, 0, 100), 'sort_order' => (int) ($p['sort_order'] ?? 0), 'is_ec' => empty($p['is_ec']) ? 0 : 1,
            ], 'id = :id', ['id' => $id]);
        }
        foreach ((array) ($_POST['new'] ?? []) as $p) {
            $title = trim((string) ($p['title'] ?? ''));
            if ($title !== '') {
                DB::insert('committee_positions', [
                    'title' => mb_substr($title, 0, 100), 'sort_order' => (int) ($p['sort_order'] ?? 0),
                    'is_ec' => empty($p['is_ec']) ? 0 : 1, 'created_at' => now(),
                ]);
            }
        }
        flash('success', 'The list of posts was saved. Committees already entered keep their own posts.');
        redirect('/admin/committee/positions');
    }

    private static function validDate(string $d): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $d);
        return $dt !== false && $dt->format('Y-m-d') === $d;
    }
}
