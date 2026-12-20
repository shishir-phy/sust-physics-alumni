<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Attachments;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Feed;
use App\Core\LinkPreview;
use App\Core\Session;
use App\Core\Upload;

/** Community feed: subscribed members (and EC/admins) only, enforced by the 'member' route guard. */
final class FeedController
{
    private const PER_PAGE = 15;
    private const POSTS_PER_HOUR = 10;
    private const COMMENTS_PER_HOUR = 60;

    public function index(): void
    {
        $user = Auth::user();
        $where = '1 = 1';
        $params = [];
        if (input('mine')) {
            $where = 'p.user_id = ?';
            $params[] = $user['id'];
        }
        $visible = Feed::canModerate($user) ? '' : " AND p.status = 'visible'";
        $p = paginate((int) DB::value("SELECT COUNT(*) FROM feed_posts p WHERE $where$visible", $params), self::PER_PAGE);
        $posts = Feed::load($where, $params, $user, $p['limit'], $p['offset']);
        view('feed/index', ['title' => 'Community', 'posts' => $posts, 'p' => $p, 'user' => $user, 'mine' => (bool) input('mine')]);
    }

    public function show(string $id): void
    {
        $user = Auth::user();
        $post = Feed::post((int) $id, $user) ?? abort(404);
        view('feed/show', ['title' => 'Post by ' . $post['full_name'], 'post' => $post, 'user' => $user]);
    }

    public function store(): void
    {
        $user = Auth::user();
        $recent = (int) DB::value('SELECT COUNT(*) FROM feed_posts WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$user['id']]);
        if ($recent >= self::POSTS_PER_HOUR) {
            $this->fail('You have posted a lot in the last hour. Please wait a little before posting again.');
        }

        $body = trim(str_replace("\r\n", "\n", (string) input('body', '')));
        if (mb_strlen($body) > 5000) {
            $this->fail('Posts can be up to 5,000 characters.');
        }

        // Poll (optional)
        $poll = null;
        if (input('add_poll')) {
            $question = trim((string) input('poll_question', ''));
            $options = array_values(array_filter(
                array_map(fn ($o) => mb_substr(trim((string) $o), 0, 150), (array) input('poll_options', [])),
                fn ($o) => $o !== ''
            ));
            $options = array_values(array_unique($options));
            if ($question === '' || mb_strlen($question) > 300) {
                $this->fail('Please write the poll question (up to 300 characters).');
            }
            if (count($options) < 2 || count($options) > Feed::MAX_POLL_OPTIONS) {
                $this->fail('A poll needs 2 to ' . Feed::MAX_POLL_OPTIONS . ' different options.');
            }
            $closes = trim((string) input('poll_closes_at', ''));
            $closesAt = null;
            if ($closes !== '') {
                $ts = strtotime($closes);
                if (!$ts || $ts <= time()) {
                    $this->fail('The poll closing time must be in the future.');
                }
                $closesAt = date('Y-m-d H:i:s', $ts);
            }
            $poll = ['question' => $question, 'options' => $options, 'multiple' => input('poll_multiple') ? 1 : 0, 'closes_at' => $closesAt];
        }

        $files = Upload::files('images');
        if (count($files) > Feed::MAX_IMAGES) {
            $this->fail('You can add up to ' . Feed::MAX_IMAGES . ' pictures to a post.');
        }
        $pdfCount = count(Upload::files('attachments'));
        if ($pdfCount > Feed::MAX_PDFS) {
            $this->fail('You can attach up to ' . Feed::MAX_PDFS . ' PDF files to a post.');
        }
        if ($body === '' && !$files && !$poll && !$pdfCount) {
            $this->fail('Write something, add a picture or a PDF, or create a poll.');
        }

        // Store pictures first, so a bad file stops the post before anything is saved.
        $stored = [];
        try {
            foreach ($files as $f) {
                $stored[] = Upload::imageWithSize($f, 'feed', 1600);
            }
        } catch (\RuntimeException $ex) {
            foreach ($stored as $s) {
                Upload::delete($s[0]);
            }
            $this->fail($ex->getMessage());
        }
        [$pdfs, $pdfErrors] = Attachments::fromRequest('attachments');
        if ($pdfErrors) {
            foreach ($stored as $s) {
                Upload::delete($s[0]);
            }
            $this->fail(implode(' ', $pdfErrors));
        }

        $link = null;
        if ($url = LinkPreview::firstUrl($body)) {
            $link = LinkPreview::build($url) ?? ['url' => $url, 'title' => null, 'description' => null, 'image' => null, 'site' => parse_url($url, PHP_URL_HOST)];
        }

        $postId = DB::insert('feed_posts', [
            'user_id'          => $user['id'],
            'body'             => $body !== '' ? $body : null,
            'link_url'         => $link['url'] ?? null,
            'link_title'       => $link['title'] ?? null,
            'link_description' => $link['description'] ?? null,
            'link_image'       => $link['image'] ?? null,
            'link_site'        => $link['site'] ?? null,
            'created_at'       => now(),
        ]);
        foreach ($stored as $i => [$path, $w, $h]) {
            DB::insert('feed_images', ['post_id' => $postId, 'path' => $path, 'width' => $w, 'height' => $h, 'sort_order' => $i]);
        }
        Attachments::attach('post', $postId, $pdfs, (int) $user['id']);
        if ($poll) {
            $pollId = DB::insert('feed_polls', ['post_id' => $postId, 'question' => $poll['question'], 'multiple' => $poll['multiple'], 'closes_at' => $poll['closes_at']]);
            foreach ($poll['options'] as $i => $label) {
                DB::insert('feed_poll_options', ['poll_id' => $pollId, 'label' => $label, 'sort_order' => $i]);
            }
        }
        flash('success', 'Posted.');
        redirect('/feed#post-' . $postId);
    }

    public function like(string $id): void
    {
        $user = Auth::user();
        $post = $this->visiblePost((int) $id);
        $exists = DB::value('SELECT COUNT(*) FROM feed_likes WHERE post_id = ? AND user_id = ?', [$post['id'], $user['id']]);
        if ($exists) {
            DB::query('DELETE FROM feed_likes WHERE post_id = ? AND user_id = ?', [$post['id'], $user['id']]);
        } else {
            DB::query('INSERT IGNORE INTO feed_likes (post_id, user_id, created_at) VALUES (?, ?, NOW())', [$post['id'], $user['id']]);
        }
        $count = (int) DB::value('SELECT COUNT(*) FROM feed_likes WHERE post_id = ?', [$post['id']]);
        DB::update('feed_posts', ['like_count' => $count], 'id = :id', ['id' => $post['id']]);
        if ($this->wantsJson()) {
            header('Content-Type: application/json');
            echo json_encode(['liked' => !$exists, 'count' => $count]);
            exit;
        }
        redirect($this->back((int) $post['id']));
    }

    public function comment(string $id): void
    {
        $user = Auth::user();
        $post = $this->visiblePost((int) $id);
        $body = trim(str_replace("\r\n", "\n", (string) input('body', '')));
        if ($body === '' || mb_strlen($body) > 2000) {
            flash('error', 'Comments can be 1 to 2,000 characters.');
            redirect($this->back((int) $post['id']));
        }
        $recent = (int) DB::value('SELECT COUNT(*) FROM feed_comments WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$user['id']]);
        if ($recent >= self::COMMENTS_PER_HOUR) {
            flash('error', 'You have commented a lot in the last hour. Please wait a little.');
            redirect($this->back((int) $post['id']));
        }
        $cid = DB::insert('feed_comments', ['post_id' => $post['id'], 'user_id' => $user['id'], 'body' => $body, 'created_at' => now()]);
        DB::query('UPDATE feed_posts SET comment_count = (SELECT COUNT(*) FROM feed_comments WHERE post_id = ?) WHERE id = ?', [$post['id'], $post['id']]);
        Feed::notify((int) $post['user_id'], 'comment', (int) $user['id'], (int) $post['id'], $cid);
        redirect($this->back((int) $post['id'], 'comment-' . $cid));
    }

    public function deleteComment(string $id): void
    {
        $user = Auth::user();
        $c = DB::one('SELECT * FROM feed_comments WHERE id = ?', [(int) $id]) ?? abort(404);
        if ((int) $c['user_id'] !== (int) $user['id'] && !Feed::canModerate($user)) {
            abort(403);
        }
        DB::query('DELETE FROM feed_comments WHERE id = ?', [$c['id']]);
        DB::query('DELETE FROM notifications WHERE comment_id = ?', [$c['id']]);
        DB::query('UPDATE feed_posts SET comment_count = (SELECT COUNT(*) FROM feed_comments WHERE post_id = ?) WHERE id = ?', [$c['post_id'], $c['post_id']]);
        flash('success', 'Comment deleted.');
        redirect($this->back((int) $c['post_id']));
    }

    public function vote(string $id): void
    {
        $user = Auth::user();
        $post = $this->visiblePost((int) $id);
        $poll = DB::one('SELECT * FROM feed_polls WHERE post_id = ?', [$post['id']]) ?? abort(404);
        $back = $this->back((int) $post['id']);
        if ($poll['closes_at'] !== null && strtotime($poll['closes_at']) <= time()) {
            flash('error', 'This poll has closed.');
            redirect($back);
        }
        $valid = array_map('intval', array_column(DB::all('SELECT id FROM feed_poll_options WHERE poll_id = ?', [$poll['id']]), 'id'));
        $chosen = array_values(array_unique(array_intersect(array_map('intval', (array) input('options', [])), $valid)));
        if (!$chosen || (!$poll['multiple'] && count($chosen) > 1)) {
            flash('error', $poll['multiple'] ? 'Choose at least one option.' : 'Choose one option.');
            redirect($back);
        }
        $pdo = DB::pdo();
        $pdo->beginTransaction();
        // Lock this member's votes on the poll so a double click can't vote twice.
        if (DB::value('SELECT COUNT(*) FROM feed_poll_votes WHERE poll_id = ? AND user_id = ? FOR UPDATE', [$poll['id'], $user['id']])) {
            $pdo->rollBack();
            flash('info', 'You have already voted in this poll.');
            redirect($back);
        }
        foreach ($chosen as $opt) {
            DB::query('INSERT IGNORE INTO feed_poll_votes (poll_id, option_id, user_id, created_at) VALUES (?, ?, ?, NOW())', [$poll['id'], $opt, $user['id']]);
        }
        $pdo->commit();
        redirect($back);
    }

    public function report(string $id): void
    {
        $user = Auth::user();
        $post = $this->visiblePost((int) $id);
        if ((int) $post['user_id'] === (int) $user['id']) {
            redirect($this->back((int) $post['id']));
        }
        $reason = mb_substr(trim((string) input('reason', '')), 0, 500) ?: null;
        DB::query(
            "INSERT INTO feed_reports (post_id, user_id, reason, status, created_at) VALUES (?, ?, ?, 'open', NOW())
             ON DUPLICATE KEY UPDATE reason = VALUES(reason), status = 'open', created_at = NOW()",
            [$post['id'], $user['id'], $reason]
        );
        error_log(sprintf('[feed] user %d reported post %d', $user['id'], $post['id']));
        flash('success', 'Thanks. The committee will review this post.');
        redirect($this->back((int) $post['id']));
    }

    /** delete (author or EC/admin) | hide | unhide (EC/admin) */
    public function moderate(string $id): void
    {
        $user = Auth::user();
        $post = DB::one('SELECT * FROM feed_posts WHERE id = ?', [(int) $id]) ?? abort(404);
        $action = (string) input('action');
        $isMod = Feed::canModerate($user);
        $own = (int) $post['user_id'] === (int) $user['id'];

        if ($action === 'delete' && ($own || $isMod)) {
            Feed::delete($post);
            if (!$own) {
                error_log(sprintf('[feed] moderator %d deleted post %d by user %d', $user['id'], $post['id'], $post['user_id']));
            }
            flash('success', 'Post deleted.');
            redirect(str_starts_with((string) input('back'), '/admin/feed') ? '/admin/feed' : '/feed');
        }
        if (!$isMod || !in_array($action, ['hide', 'unhide'], true)) {
            abort(403);
        }
        if ($action === 'hide') {
            DB::update('feed_posts', ['status' => 'hidden', 'hidden_by' => $user['id'], 'hidden_at' => now()], 'id = :id', ['id' => $post['id']]);
            DB::query("UPDATE feed_reports SET status = 'actioned', resolved_by = ?, resolved_at = NOW() WHERE post_id = ? AND status = 'open'", [$user['id'], $post['id']]);
            flash('success', 'Post hidden. Only the EC and admins can see it now.');
        } else {
            DB::update('feed_posts', ['status' => 'visible', 'hidden_by' => null, 'hidden_at' => null], 'id = :id', ['id' => $post['id']]);
            flash('success', 'Post is visible again.');
        }
        redirect(str_starts_with((string) input('back'), '/admin/feed') ? '/admin/feed' : $this->back((int) $post['id']));
    }

    public function notifications(): void
    {
        $user = Auth::user();
        $rows = DB::all(
            "SELECT n.*, a.full_name AS actor_name, a.photo AS actor_photo, LEFT(c.body, 140) AS comment_excerpt
             FROM notifications n
             LEFT JOIN users a ON a.id = n.actor_id
             LEFT JOIN feed_comments c ON c.id = n.comment_id
             WHERE n.user_id = ? ORDER BY n.created_at DESC, n.id DESC LIMIT 50",
            [$user['id']]
        );
        DB::query('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [$user['id']]);
        view('feed/notifications', ['title' => 'Notifications', 'rows' => $rows]);
    }

    /** EC/admin: reported and hidden posts. */
    public function adminIndex(): void
    {
        $user = Auth::user();
        $tab = input('tab') === 'hidden' ? 'hidden' : 'reported';
        $where = $tab === 'hidden'
            ? "p.status = 'hidden'"
            : "p.id IN (SELECT post_id FROM feed_reports WHERE status = 'open')";
        $posts = Feed::load($where, [], $user, 100, 0, 0);
        $reports = [];
        if ($posts) {
            $in = implode(',', array_map(fn ($p) => (int) $p['id'], $posts));
            foreach (DB::all("SELECT r.*, u.full_name FROM feed_reports r JOIN users u ON u.id = r.user_id WHERE r.post_id IN ($in) AND r.status = 'open' ORDER BY r.created_at") as $r) {
                $reports[$r['post_id']][] = $r;
            }
        }
        view('admin/feed', ['title' => 'Community moderation', 'posts' => $posts, 'reports' => $reports, 'tab' => $tab], 'layouts/admin');
    }

    public function dismissReports(string $id): void
    {
        DB::query("UPDATE feed_reports SET status = 'dismissed', resolved_by = ?, resolved_at = NOW() WHERE post_id = ? AND status = 'open'", [Auth::id(), (int) $id]);
        flash('success', 'Reports dismissed; the post stays up.');
        redirect('/admin/feed');
    }

    private function visiblePost(int $id): array
    {
        $post = DB::one('SELECT * FROM feed_posts WHERE id = ?', [$id]) ?? abort(404);
        if ($post['status'] !== 'visible' && !Feed::canModerate(Auth::user())) {
            abort(404);
        }
        return $post;
    }

    /** Where to go after an action: the single post page if we came from it, else the feed. */
    private function back(int $postId, string $anchor = ''): string
    {
        $anchor = '#' . ($anchor !== '' ? $anchor : 'post-' . $postId);
        $b = (string) input('back', '');
        if ($b === '/feed/' . $postId || preg_match('~^/feed(\?(page=\d+|mine=1)(&page=\d+)?)?$~', $b)) {
            return $b . $anchor;
        }
        return '/feed/' . $postId . $anchor;
    }

    private function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    private function fail(string $message): never
    {
        Session::withInput([
            'body' => (string) input('body', ''), 'add_poll' => input('add_poll'), 'poll_question' => (string) input('poll_question', ''),
            'poll_options' => (array) input('poll_options', []), 'poll_multiple' => input('poll_multiple'), 'poll_closes_at' => (string) input('poll_closes_at', ''),
        ]);
        flash('error', $message);
        redirect('/feed');
    }
}
