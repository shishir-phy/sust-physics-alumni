<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Attachments;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Session;
use App\Core\Upload;
use App\Core\Validator;

final class NewsController
{
    // ------------------------------------------------------------------ public (everyone)

    public function index(): void
    {
        $p = paginate((int) DB::value("SELECT COUNT(*) FROM news WHERE status = 'published'"), 12);
        $items = DB::all("SELECT * FROM news WHERE status = 'published' ORDER BY published_at DESC LIMIT {$p['limit']} OFFSET {$p['offset']}");
        view('news/index', ['title' => 'News and Notices', 'items' => $items, 'p' => $p]);
    }

    public function show(string $slug): void
    {
        $item = DB::one('SELECT n.*, u.full_name AS author FROM news n LEFT JOIN users u ON u.id = n.author_id WHERE n.slug = ?', [$slug]);
        if (!$item || ($item['status'] !== 'published' && !can_manage())) {
            abort(404);
        }
        $more = DB::all("SELECT title, slug, published_at FROM news WHERE status = 'published' AND id <> ? ORDER BY published_at DESC LIMIT 4", [$item['id']]);
        view('news/show', ['title' => $item['title'], 'item' => $item, 'more' => $more, 'attachments' => Attachments::for('news', (int) $item['id'])]);
    }

    // ------------------------------------------------------------------ admin (EC + admin)

    public function adminIndex(): void
    {
        $items = DB::all('SELECT n.*, u.full_name AS author FROM news n LEFT JOIN users u ON u.id = n.author_id ORDER BY COALESCE(n.published_at, n.created_at) DESC');
        view('admin/news/index', ['title' => 'News', 'items' => $items], 'layouts/admin');
    }

    public function create(): void
    {
        view('admin/news/form', ['title' => 'New post', 'item' => [
            'id' => null, 'title' => '', 'summary' => '', 'body' => '', 'status' => 'published', 'cover_image' => null, 'slug' => '',
        ]], 'layouts/admin');
    }

    public function edit(string $id): void
    {
        $item = DB::one('SELECT * FROM news WHERE id = ?', [(int) $id]) ?? abort(404);
        view('admin/news/form', ['title' => 'Edit post', 'item' => $item, 'attachments' => Attachments::for('news', (int) $item['id'])], 'layouts/admin');
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function update(string $id): void
    {
        $this->save(DB::one('SELECT * FROM news WHERE id = ?', [(int) $id]) ?? abort(404));
    }

    public function delete(string $id): void
    {
        $item = DB::one('SELECT * FROM news WHERE id = ?', [(int) $id]) ?? abort(404);
        Upload::delete($item['cover_image']);
        Attachments::deleteAll('news', (int) $item['id']);
        DB::query('DELETE FROM news WHERE id = ?', [$item['id']]);
        flash('success', 'Post deleted.');
        redirect('/admin/news');
    }

    private function save(?array $existing): void
    {
        $data = $_POST;
        $v = Validator::make($data, [
            'title'   => 'required|max:200',
            'summary' => 'max:400',
            'body'    => 'required|max:60000',
            'status'  => 'required|in:draft,published',
        ]);
        $cover = null;
        if (!empty($_FILES['cover_image']['name'])) {
            try {
                $cover = Upload::image($_FILES['cover_image'], 'news', 1600);
            } catch (\RuntimeException $ex) {
                $v->addError('cover_image', $ex->getMessage());
            }
        }
        $removeIds = (array) ($data['delete_attachment'] ?? []);
        $pdfs = [];
        if (!$v->fails()) {
            [$pdfs, $pdfErrors] = Attachments::fromRequest('attachments', Attachments::keptCount('news', $existing ? (int) $existing['id'] : null, $removeIds));
            if ($pdfErrors) {
                $v->addError('attachments', implode(' ', $pdfErrors));
            }
        }
        if ($v->fails()) {
            Upload::delete($cover);
            Session::withInput($data, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect($existing ? '/admin/news/' . $existing['id'] . '/edit' : '/admin/news/new');
        }

        $row = [
            'title'   => trim((string) $data['title']),
            'summary' => trim((string) ($data['summary'] ?? '')) ?: null,
            'body'    => trim((string) $data['body']),
            'status'  => $data['status'],
        ];
        if ($row['status'] === 'published' && empty($existing['published_at'])) {
            $row['published_at'] = now();
        }
        if ($cover !== null) {
            $row['cover_image'] = $cover;
            Upload::delete($existing['cover_image'] ?? null);
        } elseif (!empty($data['remove_cover']) && $existing) {
            Upload::delete($existing['cover_image']);
            $row['cover_image'] = null;
        }

        if ($existing) {
            DB::update('news', $row + ['updated_at' => now()], 'id = :id', ['id' => $existing['id']]);
            $newsId = (int) $existing['id'];
        } else {
            $slug = make_slug($row['title'], 'news');
            $newsId = DB::insert('news', $row + ['slug' => $slug, 'author_id' => Auth::id(), 'created_at' => now()]);
        }
        if ($existing) {
            Attachments::removeTicked('news', $newsId, $removeIds);
        }
        Attachments::attach('news', $newsId, $pdfs, Auth::id());
        flash('success', $row['status'] === 'published' ? 'Post published.' : 'Draft saved.');
        redirect('/admin/news');
    }
}
