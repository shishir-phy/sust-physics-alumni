<?php
declare(strict_types=1);

namespace App\Core;

/** Loading and shaping community feed posts for display. */
final class Feed
{
    public const MAX_IMAGES = 4;
    public const MAX_POLL_OPTIONS = 10;
    public const MAX_PDFS = 3;
    public const PREVIEW_COMMENTS = 3;

    public static function canModerate(?array $u): bool
    {
        return Membership::canManageContent($u);
    }

    /** One post, or null if it doesn't exist or this viewer may not see it. */
    public static function post(int $id, array $viewer): ?array
    {
        $rows = self::load('p.id = ?', [$id], $viewer, 1, 0, PHP_INT_MAX);
        return $rows[0] ?? null;
    }

    /**
     * Posts with author, images, poll, like state and recent comments.
     * Hidden posts are only shown to moderators (so they can restore them).
     */
    public static function load(string $where, array $params, array $viewer, int $limit, int $offset, int $commentsPerPost = self::PREVIEW_COMMENTS): array
    {
        if (!self::canModerate($viewer)) {
            $where .= " AND p.status = 'visible'";
        }
        $posts = DB::all(
            "SELECT p.*, u.full_name, u.photo, u.session, u.member_id AS author_member_id,
                    (SELECT COUNT(*) FROM feed_reports r WHERE r.post_id = p.id AND r.status = 'open') AS open_reports
             FROM feed_posts p JOIN users u ON u.id = p.user_id
             WHERE $where ORDER BY p.created_at DESC, p.id DESC LIMIT $limit OFFSET $offset",
            $params
        );
        if (!$posts) {
            return [];
        }
        $ids = array_map(fn ($p) => (int) $p['id'], $posts);
        $in = implode(',', $ids);
        $uid = (int) $viewer['id'];

        $images = [];
        foreach (DB::all("SELECT * FROM feed_images WHERE post_id IN ($in) ORDER BY sort_order, id") as $img) {
            $images[$img['post_id']][] = $img;
        }
        $attachments = Attachments::forMany('post', $ids);
        $liked = array_flip(array_map('intval', array_column(DB::all("SELECT post_id FROM feed_likes WHERE user_id = ? AND post_id IN ($in)", [$uid]), 'post_id')));
        $reported = array_flip(array_map('intval', array_column(DB::all("SELECT post_id FROM feed_reports WHERE user_id = ? AND post_id IN ($in)", [$uid]), 'post_id')));

        $polls = [];
        foreach (DB::all("SELECT * FROM feed_polls WHERE post_id IN ($in)") as $poll) {
            $polls[$poll['post_id']] = self::pollData($poll, $uid);
        }

        $comments = [];
        foreach ($ids as $pid) {
            $comments[$pid] = [];
        }
        if ($commentsPerPost > 0) {
            // Latest N comments per post, shown oldest first.
            $rows = DB::all(
                "SELECT c.*, u.full_name, u.photo FROM feed_comments c JOIN users u ON u.id = c.user_id
                 WHERE c.post_id IN ($in) ORDER BY c.created_at DESC, c.id DESC"
            );
            foreach ($rows as $c) {
                if (count($comments[$c['post_id']]) < $commentsPerPost) {
                    $comments[$c['post_id']][] = $c;
                }
            }
            foreach ($comments as &$list) {
                $list = array_reverse($list);
            }
            unset($list);
        }

        foreach ($posts as &$p) {
            $id = (int) $p['id'];
            $p['images'] = $images[$id] ?? [];
            $p['poll'] = $polls[$id] ?? null;
            $p['attachments'] = $attachments[$id] ?? [];
            $p['liked'] = isset($liked[$id]);
            $p['reported'] = isset($reported[$id]);
            $p['comments'] = $comments[$id];
            $p['can_delete'] = (int) $p['user_id'] === $uid || self::canModerate($viewer);
        }
        return $posts;
    }

    public static function pollData(array $poll, int $userId): array
    {
        $options = DB::all(
            'SELECT o.*, (SELECT COUNT(*) FROM feed_poll_votes v WHERE v.option_id = o.id) AS votes
             FROM feed_poll_options o WHERE o.poll_id = ? ORDER BY o.sort_order, o.id',
            [$poll['id']]
        );
        $mine = array_map('intval', array_column(DB::all('SELECT option_id FROM feed_poll_votes WHERE poll_id = ? AND user_id = ?', [$poll['id'], $userId]), 'option_id'));
        $voters = (int) DB::value('SELECT COUNT(DISTINCT user_id) FROM feed_poll_votes WHERE poll_id = ?', [$poll['id']]);
        $closed = $poll['closes_at'] !== null && strtotime($poll['closes_at']) <= time();
        return $poll + [
            'options' => $options,
            'mine'    => $mine,
            'voted'   => (bool) $mine,
            'voters'  => $voters,
            'closed'  => $closed,
            // Results show after you vote, or once the poll has closed.
            'show_results' => $mine || $closed,
        ];
    }

    /** Delete a post and its uploaded pictures. */
    public static function delete(array $post): void
    {
        foreach (DB::all('SELECT path FROM feed_images WHERE post_id = ?', [$post['id']]) as $img) {
            Upload::delete($img['path']);
        }
        Upload::delete($post['link_image'] ?? null);
        Attachments::deleteAll('post', (int) $post['id']);
        DB::query('DELETE FROM feed_posts WHERE id = ?', [$post['id']]);
    }

    public static function notify(int $userId, string $type, int $actorId, ?int $postId = null, ?int $commentId = null): void
    {
        if ($userId === $actorId) {
            return;
        }
        DB::insert('notifications', [
            'user_id' => $userId, 'type' => $type, 'actor_id' => $actorId,
            'post_id' => $postId, 'comment_id' => $commentId, 'created_at' => now(),
        ]);
    }

    public static function unreadCount(int $userId): int
    {
        return (int) DB::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }
}
