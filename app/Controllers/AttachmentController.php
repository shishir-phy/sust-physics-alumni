<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Attachments;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Feed;
use App\Core\Middleware;

/** Serves PDF attachments with the same access rules as the page they belong to. */
final class AttachmentController
{
    public function show(string $id): void
    {
        $a = DB::one('SELECT * FROM attachments WHERE id = ?', [(int) $id]) ?? abort(404);
        $owner = (int) $a['owner_id'];

        switch ($a['owner_type']) {
            case 'news': // public once published; drafts only for EC and admins
                $status = DB::value('SELECT status FROM news WHERE id = ?', [$owner]) ?? abort(404);
                if ($status !== 'published' && !can_manage()) {
                    abort(404);
                }
                break;

            case 'event': // public unless the event is a draft
                $status = DB::value('SELECT status FROM events WHERE id = ?', [$owner]) ?? abort(404);
                if ($status === 'draft' && !can_manage()) {
                    abort(404);
                }
                break;

            case 'job': // members only, like the job board
                Middleware::handle('member');
                $job = DB::one('SELECT status, posted_by FROM jobs WHERE id = ?', [$owner]) ?? abort(404);
                if ($job['status'] !== 'approved' && (int) $job['posted_by'] !== Auth::id() && !can_manage()) {
                    abort(404);
                }
                break;

            case 'post': // Community feed: members only; hidden posts only for moderators
                Middleware::handle('member');
                Feed::post($owner, Auth::user()) ?? abort(404);
                break;

            default:
                abort(404);
        }

        $abs = Attachments::path($a['path']) ?? abort(404);
        $name = Attachments::cleanName((string) $a['original_name']);
        $ascii = preg_replace('/[^A-Za-z0-9._ ()-]/', '_', $name);
        $disposition = input('download') ? 'attachment' : 'inline';

        header('Content-Type: application/pdf');
        header('Content-Length: ' . filesize($abs));
        header("Content-Disposition: $disposition; filename=\"$ascii\"; filename*=UTF-8''" . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; object-src 'self'");
        readfile($abs);
        exit;
    }
}
