<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Session;
use App\Core\Upload;
use App\Core\Validator;

final class EventController
{
    // ------------------------------------------------------------------ public: everyone sees the list

    public function index(): void
    {
        $upcoming = DB::all("SELECT e.*, (SELECT COALESCE(SUM(1 + r.guests), 0) FROM event_registrations r WHERE r.event_id = e.id AND r.status <> 'cancelled') AS taken
                             FROM events e WHERE e.status IN ('published','cancelled') AND COALESCE(e.ends_at, e.starts_at) >= NOW() ORDER BY e.starts_at");
        $past = DB::all("SELECT * FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) < NOW() ORDER BY starts_at DESC LIMIT 12");
        view('events/index', ['title' => 'Events', 'upcoming' => $upcoming, 'past' => $past]);
    }

    public function show(string $slug): void
    {
        $event = DB::one('SELECT * FROM events WHERE slug = ?', [$slug]);
        if (!$event || ($event['status'] === 'draft' && !can_manage())) {
            abort(404);
        }
        $taken = $this->seatsTaken((int) $event['id']);
        $mine = Auth::check()
            ? DB::one('SELECT * FROM event_registrations WHERE event_id = ? AND user_id = ?', [$event['id'], Auth::id()])
            : null;
        view('events/show', [
            'title' => $event['title'], 'event' => $event, 'taken' => $taken, 'mine' => $mine,
            'closedReason' => $this->closedReason($event, $taken, 1),
        ]);
    }

    // ------------------------------------------------------------------ RSVP (subscribed members)

    public function rsvp(string $slug): void
    {
        $event = DB::one("SELECT * FROM events WHERE slug = ? AND status = 'published'", [$slug]) ?? abort(404);
        $guests = max(0, min((int) $event['max_guests'], (int) input('guests', 0)));
        $existing = DB::one('SELECT * FROM event_registrations WHERE event_id = ? AND user_id = ?', [$event['id'], Auth::id()]);
        if ($existing && $existing['status'] !== 'cancelled') {
            flash('info', 'You are already registered for this event.');
            redirect('/events/' . $slug);
        }

        // Lock the event row so two people can't take the last seat at the same time.
        $pdo = DB::pdo();
        $pdo->beginTransaction();
        DB::query('SELECT id FROM events WHERE id = ? FOR UPDATE', [$event['id']]);
        $reason = $this->closedReason($event, $this->seatsTaken((int) $event['id']), 1 + $guests);
        if ($reason !== null) {
            $pdo->rollBack();
            flash('error', $reason);
            redirect('/events/' . $slug);
        }
        $due = (float) $event['fee'] + $guests * (float) $event['guest_fee'];
        $row = [
            'guests'     => $guests,
            'status'     => $due > 0 ? 'awaiting_payment' : 'confirmed',
            'amount_due' => $due,
            'note'       => mb_substr((string) input('note', ''), 0, 255) ?: null,
        ];
        if ($existing) {
            DB::update('event_registrations', $row + ['updated_at' => now()], 'id = :id', ['id' => $existing['id']]);
        } else {
            DB::insert('event_registrations', $row + ['event_id' => $event['id'], 'user_id' => Auth::id(), 'created_at' => now()]);
        }
        $pdo->commit();

        flash('success', $due > 0
            ? 'Your seat is held. Please pay ' . money($due) . ' by bank transfer and submit the payment details to confirm it.'
            : 'You’re registered. See you there!');
        redirect('/events/' . $slug);
    }

    public function cancelRsvp(string $slug): void
    {
        $event = DB::one('SELECT * FROM events WHERE slug = ?', [$slug]) ?? abort(404);
        $n = DB::query(
            "UPDATE event_registrations SET status = 'cancelled', updated_at = NOW()
             WHERE event_id = ? AND user_id = ? AND status IN ('awaiting_payment','confirmed')",
            [$event['id'], Auth::id()]
        )->rowCount();
        flash($n ? 'success' : 'info', $n
            ? 'Your registration was cancelled.'
            : 'This registration can’t be cancelled online. If you’ve already submitted a payment, please contact the committee.');
        redirect('/events/' . $slug);
    }

    private function seatsTaken(int $eventId): int
    {
        return (int) DB::value("SELECT COALESCE(SUM(1 + guests), 0) FROM event_registrations WHERE event_id = ? AND status <> 'cancelled'", [$eventId]);
    }

    /** Why registration is closed, or null if open for $seats more people. */
    private function closedReason(array $event, int $taken, int $seats): ?string
    {
        if ($event['status'] === 'cancelled') {
            return 'This event has been cancelled.';
        }
        if (strtotime($event['starts_at']) < time()) {
            return 'This event has already started.';
        }
        if ($event['rsvp_deadline'] && strtotime($event['rsvp_deadline']) < time()) {
            return 'Registration closed on ' . format_date($event['rsvp_deadline'], 'j M Y, g:i a') . '.';
        }
        if ($event['capacity'] !== null && $taken + $seats > (int) $event['capacity']) {
            return $taken >= (int) $event['capacity'] ? 'This event is full.' : 'Not enough seats left for that many guests.';
        }
        return null;
    }

    // ------------------------------------------------------------------ admin (EC + admin)

    public function adminIndex(): void
    {
        $events = DB::all("SELECT e.*,
                (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status <> 'cancelled') AS regs,
                (SELECT COALESCE(SUM(1 + r.guests), 0) FROM event_registrations r WHERE r.event_id = e.id AND r.status <> 'cancelled') AS seats
            FROM events e ORDER BY e.starts_at DESC");
        view('admin/events/index', ['title' => 'Events', 'events' => $events], 'layouts/admin');
    }

    public function create(): void
    {
        view('admin/events/form', ['title' => 'New event', 'event' => [
            'id' => null, 'title' => '', 'summary' => '', 'description' => '', 'venue' => '', 'starts_at' => '', 'ends_at' => '',
            'fee' => 0, 'guest_fee' => 0, 'max_guests' => 0, 'capacity' => '', 'rsvp_deadline' => '', 'status' => 'published', 'cover_image' => null,
        ]], 'layouts/admin');
    }

    public function edit(string $id): void
    {
        $event = DB::one('SELECT * FROM events WHERE id = ?', [(int) $id]) ?? abort(404);
        view('admin/events/form', ['title' => 'Edit event', 'event' => $event], 'layouts/admin');
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function update(string $id): void
    {
        $this->save(DB::one('SELECT * FROM events WHERE id = ?', [(int) $id]) ?? abort(404));
    }

    public function delete(string $id): void
    {
        $event = DB::one('SELECT * FROM events WHERE id = ?', [(int) $id]) ?? abort(404);
        if (DB::value("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status <> 'cancelled'", [$event['id']]) > 0) {
            flash('error', 'This event has registrations. Set it to Cancelled instead of deleting it.');
            redirect('/admin/events');
        }
        Upload::delete($event['cover_image']);
        DB::query('DELETE FROM events WHERE id = ?', [$event['id']]);
        flash('success', 'Event deleted.');
        redirect('/admin/events');
    }

    public function attendees(string $id): void
    {
        $event = DB::one('SELECT * FROM events WHERE id = ?', [(int) $id]) ?? abort(404);
        $rows = DB::all('SELECT r.*, u.full_name, u.email, u.phone, u.session
                         FROM event_registrations r JOIN users u ON u.id = r.user_id
                         WHERE r.event_id = ? ORDER BY r.status = \'cancelled\', r.created_at', [$event['id']]);

        if (input('format') === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="attendees-' . $event['slug'] . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads Bangla names correctly
            fputcsv($out, ['Name', 'Email', 'Phone', 'Session', 'Guests', 'Status', 'Amount due', 'Note', 'Registered']);
            foreach ($rows as $r) {
                fputcsv($out, [$r['full_name'], $r['email'], $r['phone'], $r['session'], $r['guests'], $r['status'], $r['amount_due'], $r['note'], $r['created_at']]);
            }
            exit;
        }
        view('admin/events/attendees', ['title' => 'Attendees', 'event' => $event, 'rows' => $rows], 'layouts/admin');
    }

    /** Admin marks a registration confirmed/cancelled by hand (e.g. paid in cash at the venue). */
    public function setRegistrationStatus(string $id, string $regId): void
    {
        $status = (string) input('status');
        if (!in_array($status, ['confirmed', 'cancelled', 'awaiting_payment'], true)) {
            abort(400);
        }
        DB::query('UPDATE event_registrations SET status = ?, updated_at = NOW() WHERE id = ? AND event_id = ?', [$status, (int) $regId, (int) $id]);
        flash('success', 'Registration updated.');
        redirect('/admin/events/' . (int) $id . '/attendees');
    }

    private function save(?array $existing): void
    {
        $data = $_POST;
        $v = Validator::make($data, [
            'title'       => 'required|max:200',
            'summary'     => 'max:400',
            'description' => 'required|max:60000',
            'venue'       => 'max:255',
            'starts_at'   => 'required',
            'fee'         => 'between:0,1000000',
            'guest_fee'   => 'between:0,1000000',
            'max_guests'  => 'between:0,20',
            'capacity'    => 'between:1,100000',
            'status'      => 'required|in:draft,published,cancelled',
        ], ['starts_at' => 'Start time', 'max_guests' => 'Guests per member', 'guest_fee' => 'Guest fee']);

        $dt = function (string $k) use ($data, $v): ?string {
            $raw = trim((string) ($data[$k] ?? ''));
            if ($raw === '') {
                return null;
            }
            $t = strtotime($raw);
            if ($t === false) {
                $v->addError($k, 'Please enter a valid date and time.');
                return null;
            }
            return date('Y-m-d H:i:s', $t);
        };
        $starts = $dt('starts_at');
        $ends = $dt('ends_at');
        $deadline = $dt('rsvp_deadline');
        if ($starts && $ends && $ends < $starts) {
            $v->addError('ends_at', 'End time must be after the start time.');
        }

        $cover = null;
        if (!empty($_FILES['cover_image']['name'])) {
            try {
                $cover = Upload::image($_FILES['cover_image'], 'events', 1600);
            } catch (\RuntimeException $ex) {
                $v->addError('cover_image', $ex->getMessage());
            }
        }
        if ($v->fails()) {
            Session::withInput($data, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect($existing ? '/admin/events/' . $existing['id'] . '/edit' : '/admin/events/new');
        }

        $row = [
            'title'         => trim((string) $data['title']),
            'summary'       => trim((string) ($data['summary'] ?? '')) ?: null,
            'description'   => trim((string) $data['description']),
            'venue'         => trim((string) ($data['venue'] ?? '')) ?: null,
            'starts_at'     => $starts,
            'ends_at'       => $ends,
            'rsvp_deadline' => $deadline,
            'fee'           => (int) ($data['fee'] ?? 0),
            'guest_fee'     => (int) ($data['guest_fee'] ?? 0),
            'max_guests'    => (int) ($data['max_guests'] ?? 0),
            'capacity'      => ($data['capacity'] ?? '') === '' ? null : (int) $data['capacity'],
            'status'        => $data['status'],
        ];
        if ($cover !== null) {
            $row['cover_image'] = $cover;
            Upload::delete($existing['cover_image'] ?? null);
        } elseif (!empty($data['remove_cover']) && $existing) {
            Upload::delete($existing['cover_image']);
            $row['cover_image'] = null;
        }

        if ($existing) {
            DB::update('events', $row + ['updated_at' => now()], 'id = :id', ['id' => $existing['id']]);
        } else {
            DB::insert('events', $row + ['slug' => make_slug($row['title'], 'events'), 'created_by' => Auth::id(), 'created_at' => now()]);
        }
        flash('success', 'Event saved.');
        redirect('/admin/events');
    }
}
