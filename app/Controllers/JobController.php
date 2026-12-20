<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Attachments;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Mailer;
use App\Core\Session;
use App\Core\Validator;

final class JobController
{
    public const TYPES = ['Full-time', 'Part-time', 'Contract', 'Internship', 'PhD/Postdoc', 'Scholarship', 'Other'];

    // ------------------------------------------------------------------ members

    public function index(): void
    {
        $q = trim((string) input('q', ''));
        $type = (string) input('type', '');
        $where = ["j.status = 'approved'", '(j.deadline IS NULL OR j.deadline >= CURDATE())'];
        $params = [];
        if ($q !== '') {
            $where[] = '(j.title LIKE ? OR j.organization LIKE ? OR j.location LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        if (in_array($type, self::TYPES, true)) {
            $where[] = 'j.job_type = ?';
            $params[] = $type;
        }
        $sqlWhere = 'WHERE ' . implode(' AND ', $where);
        $p = paginate((int) DB::value("SELECT COUNT(*) FROM jobs j $sqlWhere", $params), 20);
        $jobs = DB::all("SELECT j.*, u.full_name AS poster FROM jobs j LEFT JOIN users u ON u.id = j.posted_by
                         $sqlWhere ORDER BY j.created_at DESC LIMIT {$p['limit']} OFFSET {$p['offset']}", $params);
        view('jobs/index', ['title' => 'Job board', 'jobs' => $jobs, 'q' => $q, 'type' => $type, 'p' => $p]);
    }

    public function show(string $id): void
    {
        $job = DB::one('SELECT j.*, u.full_name AS poster, u.session AS poster_session FROM jobs j LEFT JOIN users u ON u.id = j.posted_by WHERE j.id = ?', [(int) $id]) ?? abort(404);
        if ($job['status'] !== 'approved' && (int) $job['posted_by'] !== Auth::id() && !can_manage()) {
            abort(404);
        }
        view('jobs/show', ['title' => $job['title'], 'job' => $job, 'attachments' => Attachments::for('job', (int) $job['id'])]);
    }

    public function mine(): void
    {
        $jobs = DB::all('SELECT * FROM jobs WHERE posted_by = ? ORDER BY created_at DESC', [Auth::id()]);
        view('jobs/mine', ['title' => 'My job posts', 'jobs' => $jobs]);
    }

    public function create(): void
    {
        view('jobs/form', ['title' => 'Post a job', 'job' => [
            'id' => null, 'title' => '', 'organization' => '', 'location' => '', 'job_type' => 'Full-time',
            'description' => '', 'apply_url' => '', 'apply_email' => '', 'deadline' => '',
        ]]);
    }

    public function edit(string $id): void
    {
        $job = $this->ownedOrManaged((int) $id);
        view('jobs/form', ['title' => 'Edit job post', 'job' => $job, 'attachments' => Attachments::for('job', (int) $job['id'])]);
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function update(string $id): void
    {
        $this->save($this->ownedOrManaged((int) $id));
    }

    public function close(string $id): void
    {
        $job = $this->ownedOrManaged((int) $id);
        DB::query("UPDATE jobs SET status = 'closed', updated_at = NOW() WHERE id = ?", [$job['id']]);
        flash('success', 'The job post was closed.');
        redirect(can_manage() && (int) $job['posted_by'] !== Auth::id() ? '/admin/jobs' : '/jobs/mine');
    }

    private function ownedOrManaged(int $id): array
    {
        $job = DB::one('SELECT * FROM jobs WHERE id = ?', [$id]) ?? abort(404);
        if ((int) $job['posted_by'] !== Auth::id() && !can_manage()) {
            abort(403);
        }
        return $job;
    }

    private function save(?array $existing): void
    {
        $data = $_POST;
        $v = Validator::make($data, [
            'title'        => 'required|max:200',
            'organization' => 'required|max:150',
            'location'     => 'max:150',
            'job_type'     => 'required|in:' . implode(',', self::TYPES),
            'description'  => 'required|max:30000',
            'apply_url'    => 'url|max:255',
            'apply_email'  => 'email|max:190',
        ], ['job_type' => 'Type', 'apply_url' => 'Application link', 'apply_email' => 'Application email']);
        $deadline = trim((string) ($data['deadline'] ?? ''));
        if ($deadline !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
            $v->addError('deadline', 'Please pick a valid date.');
        }
        if (trim((string) ($data['apply_url'] ?? '')) === '' && trim((string) ($data['apply_email'] ?? '')) === '') {
            $v->addError('apply_url', 'Give an application link or an email address.');
        }
        // PDF attachments (job circular, full description...).
        $removeIds = (array) ($data['delete_attachment'] ?? []);
        $pdfs = [];
        if (!$v->fails()) {
            [$pdfs, $pdfErrors] = Attachments::fromRequest('attachments', Attachments::keptCount('job', $existing ? (int) $existing['id'] : null, $removeIds));
            if ($pdfErrors) {
                $v->addError('attachments', implode(' ', $pdfErrors));
            }
        }
        if ($v->fails()) {
            Session::withInput($data, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect($existing ? '/jobs/' . $existing['id'] . '/edit' : '/jobs/new');
        }

        $n = fn (string $k) => ($x = trim((string) ($data[$k] ?? ''))) === '' ? null : $x;
        $row = [
            'title'        => trim((string) $data['title']),
            'organization' => trim((string) $data['organization']),
            'location'     => $n('location'),
            'job_type'     => $data['job_type'],
            'description'  => trim((string) $data['description']),
            'apply_url'    => $n('apply_url'),
            'apply_email'  => $n('apply_email'),
            'deadline'     => $deadline ?: null,
        ];
        // EC and admins publish directly; other members' posts (and their edits) go to review.
        $status = can_manage() ? 'approved' : 'pending';
        if ($existing) {
            if ($existing['status'] === 'closed' || $existing['status'] === 'rejected') {
                $status = can_manage() ? $existing['status'] : 'pending';
            }
            DB::update('jobs', $row + ['status' => $status, 'updated_at' => now()], 'id = :id', ['id' => $existing['id']]);
            Attachments::removeTicked('job', (int) $existing['id'], $removeIds);
            Attachments::attach('job', (int) $existing['id'], $pdfs, Auth::id());
        } else {
            $id = DB::insert('jobs', $row + ['status' => $status, 'posted_by' => Auth::id(), 'created_at' => now()]);
            Attachments::attach('job', $id, $pdfs, Auth::id());
            if ($status === 'pending') {
                Mailer::toAdmins('Job post waiting for review: ' . $row['title'], 'admin_new_job', ['job' => $row + ['id' => $id], 'poster' => Auth::user()['full_name']]);
            }
        }
        flash('success', $status === 'pending'
            ? 'Thanks! Your post will appear once an EC member reviews it.'
            : 'Job post saved.');
        redirect('/jobs/mine');
    }

    // ------------------------------------------------------------------ review (EC + admin)

    public function adminIndex(): void
    {
        $status = (string) input('status', 'pending');
        if (!in_array($status, ['pending', 'approved', 'rejected', 'closed'], true)) {
            $status = 'pending';
        }
        $jobs = DB::all('SELECT j.*, u.full_name AS poster, u.email AS poster_email FROM jobs j LEFT JOIN users u ON u.id = j.posted_by
                         WHERE j.status = ? ORDER BY j.created_at DESC LIMIT 200', [$status]);
        $counts = [];
        foreach (DB::all('SELECT status, COUNT(*) n FROM jobs GROUP BY status') as $r) {
            $counts[$r['status']] = (int) $r['n'];
        }
        view('admin/jobs/index', ['title' => 'Job posts', 'jobs' => $jobs, 'status' => $status, 'counts' => $counts], 'layouts/admin');
    }

    public function review(string $id): void
    {
        $job = DB::one('SELECT j.*, u.email AS poster_email, u.full_name AS poster FROM jobs j LEFT JOIN users u ON u.id = j.posted_by WHERE j.id = ?', [(int) $id]) ?? abort(404);
        $action = (string) input('action');
        if (!in_array($action, ['approve', 'reject'], true)) {
            abort(400);
        }
        $status = $action === 'approve' ? 'approved' : 'rejected';
        DB::query('UPDATE jobs SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $job['id']]);
        if ($job['poster_email'] && (int) $job['posted_by'] !== Auth::id()) {
            Mailer::send($job['poster_email'], 'Your job post was ' . $status . ': ' . $job['title'], 'job_reviewed', [
                'name' => $job['poster'], 'job' => $job, 'status' => $status, 'note' => trim((string) input('note', '')),
            ]);
        }
        flash('success', 'Job post ' . $status . '.');
        redirect('/admin/jobs?status=pending');
    }
}
