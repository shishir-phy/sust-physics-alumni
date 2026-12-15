<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Session;
use App\Core\Upload;
use App\Core\Validator;

final class CommitteeController
{
    // ------------------------------------------------------------------ public

    public function index(): void
    {
        $terms = DB::all('SELECT term, MAX(is_current) AS is_current FROM committee_members GROUP BY term ORDER BY MAX(is_current) DESC, term DESC');
        $term = (string) input('term', '');
        if ($term === '' && $terms) {
            $term = $terms[0]['term'];
        }
        $members = $term !== ''
            ? DB::all('SELECT c.*, u.photo AS user_photo, u.organization, u.designation
                       FROM committee_members c LEFT JOIN users u ON u.id = c.user_id
                       WHERE c.term = ? ORDER BY c.sort_order, c.id', [$term])
            : [];
        view('committee/index', ['title' => 'Executive committee', 'terms' => $terms, 'term' => $term, 'members' => $members]);
    }

    // ------------------------------------------------------------------ admin

    public function adminIndex(): void
    {
        $rows = DB::all('SELECT c.*, u.email AS user_email, u.full_name AS user_name
                         FROM committee_members c LEFT JOIN users u ON u.id = c.user_id
                         ORDER BY c.is_current DESC, c.term DESC, c.sort_order, c.id');
        view('admin/committee/index', ['title' => 'Committee', 'rows' => $rows], 'layouts/admin');
    }

    public function create(): void
    {
        $last = DB::one('SELECT term FROM committee_members WHERE is_current = 1 ORDER BY id DESC LIMIT 1');
        view('admin/committee/form', ['title' => 'Add committee member', 'row' => [
            'id' => null, 'name' => '', 'position' => '', 'term' => $last['term'] ?? '', 'session' => '', 'email' => '',
            'phone' => '', 'sort_order' => 10, 'is_current' => 1, 'photo' => null, 'user_email' => '',
        ]], 'layouts/admin');
    }

    public function edit(string $id): void
    {
        $row = DB::one('SELECT c.*, u.email AS user_email FROM committee_members c LEFT JOIN users u ON u.id = c.user_id WHERE c.id = ?', [(int) $id]) ?? abort(404);
        view('admin/committee/form', ['title' => 'Edit committee member', 'row' => $row], 'layouts/admin');
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function update(string $id): void
    {
        $row = DB::one('SELECT * FROM committee_members WHERE id = ?', [(int) $id]) ?? abort(404);
        $this->save($row);
    }

    public function delete(string $id): void
    {
        $row = DB::one('SELECT * FROM committee_members WHERE id = ?', [(int) $id]) ?? abort(404);
        Upload::delete($row['photo']);
        DB::query('DELETE FROM committee_members WHERE id = ?', [$row['id']]);
        flash('success', $row['name'] . ' was removed from the committee list.');
        redirect('/admin/committee');
    }

    /** Mark every entry of one term as current and all others as past. */
    public function setCurrentTerm(): void
    {
        $term = (string) input('term', '');
        if ($term !== '') {
            DB::query('UPDATE committee_members SET is_current = (term = ?)', [$term]);
            flash('success', "The $term committee is now the current one. Its linked members have EC access.");
        }
        redirect('/admin/committee');
    }

    private function save(?array $existing): void
    {
        $data = $_POST;
        $v = Validator::make($data, [
            'name'       => 'required|max:150',
            'position'   => 'required|max:100',
            'term'       => 'required|max:20',
            'session'    => 'max:20',
            'email'      => 'email|max:190',
            'phone'      => 'max:30',
            'sort_order' => 'int',
            'user_email' => 'email',
        ], ['user_email' => 'Linked account email', 'sort_order' => 'Order']);

        $userId = null;
        $userEmail = strtolower(trim((string) ($data['user_email'] ?? '')));
        if ($userEmail !== '' && !$v->fails()) {
            $userId = DB::value("SELECT id FROM users WHERE email = ? AND status = 'active'", [$userEmail]);
            if (!$userId) {
                $v->addError('user_email', 'No approved account has this email.');
            }
        }

        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            try {
                $photo = Upload::image($_FILES['photo'], 'committee', 600);
            } catch (\RuntimeException $ex) {
                $v->addError('photo', $ex->getMessage());
            }
        }

        $back = $existing ? '/admin/committee/' . $existing['id'] . '/edit' : '/admin/committee/new';
        if ($v->fails()) {
            Session::withInput($data, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect($back);
        }

        $n = fn (string $k) => ($x = trim((string) ($data[$k] ?? ''))) === '' ? null : $x;
        $row = [
            'user_id'    => $userId ? (int) $userId : null,
            'name'       => trim((string) $data['name']),
            'position'   => trim((string) $data['position']),
            'term'       => trim((string) $data['term']),
            'session'    => $n('session'),
            'email'      => $n('email'),
            'phone'      => $n('phone'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_current' => empty($data['is_current']) ? 0 : 1,
        ];
        if ($photo !== null) {
            $row['photo'] = $photo;
            if ($existing) {
                Upload::delete($existing['photo']);
            }
        }
        if ($existing) {
            DB::update('committee_members', $row, 'id = :id', ['id' => $existing['id']]);
        } else {
            DB::insert('committee_members', $row + ['created_at' => now()]);
        }
        flash('success', 'Saved ' . $row['name'] . '.' . ($row['is_current'] && !$userId ? ' Link an account email to give them EC access.' : ''));
        redirect('/admin/committee');
    }
}
