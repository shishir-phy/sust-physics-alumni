<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\HomeSlides;

final class PageController
{
    public function home(): void
    {
        $stats = [
            'members'   => (int) DB::value("SELECT COUNT(*) FROM users WHERE status = 'active'"),
            'countries' => (int) DB::value("SELECT COUNT(DISTINCT country) FROM users WHERE status = 'active' AND country IS NOT NULL"),
            'sessions'  => (int) DB::value("SELECT COUNT(DISTINCT session) FROM users WHERE status = 'active'"),
        ];
        $events = DB::all("SELECT e.*, (SELECT path FROM event_images WHERE event_id = e.id ORDER BY sort_order, id LIMIT 1) AS cover
            FROM events e WHERE e.status = 'published' AND e.starts_at >= NOW() ORDER BY e.starts_at LIMIT 3");
        $news = DB::all("SELECT * FROM news WHERE status = 'published' ORDER BY published_at DESC LIMIT 3");
        $committee = DB::all(
            'SELECT c.*, COALESCE(c.photo, u.photo) AS photo FROM committee_members c LEFT JOIN users u ON u.id = c.user_id
             WHERE c.is_current = 1 ORDER BY c.sort_order, c.id LIMIT 4'
        );
        view('pages/home', [
            'title' => null, 'stats' => $stats, 'events' => $events, 'news' => $news,
            'committee' => $committee, 'slides' => HomeSlides::forHome(),
        ]);
    }

    public function about(): void
    {
        view('pages/about', ['title' => 'About us']);
    }

    public function contact(): void
    {
        view('pages/contact', ['title' => 'Contact']);
    }

    /** Placeholder for sections still being built. */
    public function comingSoon(): void
    {
        view('pages/coming-soon', ['title' => current_path() === '/donate' ? 'Donate' : 'Coming soon']);
    }

    /** Renders Markdown for the editor's Preview tab. */
    public function markdownPreview(): void
    {
        header('Content-Type: text/html; charset=utf-8');
        echo markdown((string) ($_POST['text'] ?? ''));
    }

    public function membership(): void
    {
        view('pages/membership', ['title' => 'Membership']);
    }
}
