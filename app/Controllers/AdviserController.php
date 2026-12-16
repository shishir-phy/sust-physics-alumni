<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Session;
use App\Core\Upload;
use App\Core\Validator;

/** Advisers: a standing list kept by the admin, separate from the committees. Need not be alumni. */
final class AdviserController
{
    public static function all(): array
    {
        return DB::all('SELECT a.*, u.photo AS user_photo, u.session AS user_session
                        FROM advisers a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.sort_order, a.id');
    }

    public function index(): void
    {
        view('admin/advisers/index', ['title' => 'Advisers', 'rows' => self::all()], 'layouts/admin');
    }

    public function create(): void
    {
        $next = (int) DB::value('SELECT COALESCE(MAX(sort_order), 0) FROM advisers') + 10;
        $this->form(['id' => null, 'user_id' => null, 'name' => '', 'title' => '', 'photo' => null, 'email' => '', 'phone' => '', 'sort_order' => $next]);
    }

    public function edit(string $id): void
    {
        $this->form(DB::one('SELECT * FROM advisers WHERE id = ?', [(int) $id]) ?? abort(404));
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function update(string $id): void
    {
        $this->save(DB::one('SELECT * FROM advisers WHERE id = ?', [(int) $id]) ?? abort(404));
    }

    public function delete(string $id): void
    {
        $a = DB::one('SELECT * FROM advisers WHERE id = ?', [(int) $id]) ?? abort(404);
        Upload::delete($a['photo']);
        DB::query('DELETE FROM advisers WHERE id = ?', [$a['id']]);
        flash('success', $a['name'] . ' was removed from the advisers.');
        redirect('/admin/advisers');
    }

    private function form(array $row): void
    {
        $members = DB::all("SELECT id, full_name, session, email FROM users WHERE status = 'active' ORDER BY full_name");
        view('admin/advisers/form', ['title' => $row['id'] ? 'Edit adviser' : 'Add adviser', 'row' => $row, 'members' => $members], 'layouts/admin');
    }

    private function save(?array $existing): void
    {
        $data = $_POST;
        $v = Validator::make($data, [
            'name'       => 'max:150',
            'title'      => 'max:190',
            'email'      => 'email|max:190',
            'phone'      => 'max:30',
            'sort_order' => 'int',
        ], ['title' => 'Title', 'sort_order' => 'Order']);
        $userId = (int) ($data['user_id'] ?? 0) ?: null;
        $user = $userId ? DB::one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$userId]) : null;
        if ($userId && !$user) {
            $v->addError('user_id', 'Please choose an account from the list.');
        }
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' && !$user) {
            $v->addError('name', 'Please enter the adviser’s name.');
        }
        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            try {
                $photo = Upload::image($_FILES['photo'], 'committee', 600);
            } catch (\RuntimeException $ex) {
                $v->addError('photo', $ex->getMessage());
            }
        }
        if ($v->fails()) {
            Upload::delete($photo);
            Session::withInput($data, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect($existing ? '/admin/advisers/' . $existing['id'] . '/edit' : '/admin/advisers/new');
        }
        $n = fn (string $k) => ($x = trim((string) ($data[$k] ?? ''))) === '' ? null : $x;
        $row = [
            'user_id'    => $user ? (int) $user['id'] : null,
            'name'       => $name !== '' ? $name : $user['full_name'],
            'title'      => $n('title'),
            'email'      => $n('email'),
            'phone'      => $n('phone'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'updated_at' => now(),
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
            DB::update('advisers', $row, 'id = :id', ['id' => $existing['id']]);
        } else {
            DB::insert('advisers', $row + ['created_at' => now()]);
        }
        flash('success', 'Saved ' . $row['name'] . '.');
        redirect('/admin/advisers');
    }
}
