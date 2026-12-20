<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Attachments;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Membership;
use App\Core\Session;
use App\Core\Upload;
use App\Core\Validator;

/**
 * Events: everyone sees them. Logged-in, approved accounts register:
 *  - members (General/Life, or admins) pay the member fee;
 *  - non-members (no subscription, or expired) may register only if the event is open to them,
 *    and pay the non-member fee.
 * Either can bring accompanying guests (adults and children, each with their own fee).
 */
final class EventController
{
    public const MAX_IMAGES = 8;
    public const MAX_PHOTOS = 40;

    // ------------------------------------------------------------------ public

    public function index(): void
    {
        $upcoming = DB::all("SELECT e.*,
                (SELECT COALESCE(SUM(1 + r.adult_guests + r.child_guests + r.small_children), 0) FROM event_registrations r WHERE r.event_id = e.id AND r.status <> 'cancelled') AS taken,
                (SELECT path FROM event_images i WHERE i.event_id = e.id ORDER BY i.sort_order, i.id LIMIT 1) AS thumb
            FROM events e WHERE e.status IN ('published','cancelled') AND COALESCE(e.ends_at, e.starts_at) >= NOW() ORDER BY e.starts_at");
        $past = DB::all("SELECT e.*, (SELECT path FROM event_images WHERE event_id = e.id ORDER BY sort_order, id LIMIT 1) AS cover,
                (SELECT COUNT(*) FROM event_photos WHERE event_id = e.id) AS photo_count
            FROM events e WHERE e.status = 'published' AND COALESCE(e.ends_at, e.starts_at) < NOW() ORDER BY e.starts_at DESC");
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
            'title'        => $event['title'],
            'event'        => $event,
            'images'       => self::images((int) $event['id']),
            'photos'       => self::photos((int) $event['id']),
            'attachments'  => Attachments::for('event', (int) $event['id']),
            'isPast'       => strtotime((string) ($event['ends_at'] ?? $event['starts_at'])) < time(),
            'taken'        => $taken,
            'mine'         => $mine,
            'closedReason' => $this->closedReason($event, $taken, 1),
        ]);
    }

    public static function photos(int $eventId): array
    {
        return DB::all('SELECT * FROM event_photos WHERE event_id = ? ORDER BY sort_order, id', [$eventId]);
    }

    public static function images(int $eventId): array
    {
        return DB::all('SELECT * FROM event_images WHERE event_id = ? ORDER BY sort_order, id', [$eventId]);
    }

    /** 'member' or 'nonmember' for pricing; null if the user can't register at all. */
    public static function attendeeType(?array $u, array $event): ?string
    {
        if (!$u || $u['status'] !== 'active') {
            return null;
        }
        if (Membership::hasMemberAccess($u)) {
            return 'member';
        }
        return (int) $event['open_to_nonmembers'] === 1 ? 'nonmember' : null;
    }

    /** Most free children (5 or under) one registration can list. */
    public const MAX_SMALL_CHILDREN = 6;

    public static function amountDue(array $event, string $type, int $adults, int $children): float
    {
        $base = $type === 'member' ? (float) $event['member_fee'] : (float) $event['nonmember_fee'];
        return $base + $adults * (float) $event['adult_guest_fee'] + $children * (float) $event['child_guest_fee'];
    }

    // ------------------------------------------------------------------ registration

    public function rsvp(string $slug): void
    {
        $event = DB::one("SELECT * FROM events WHERE slug = ? AND status = 'published'", [$slug]) ?? abort(404);
        $type = self::attendeeType(Auth::user(), $event);
        if ($type === null) {
            flash('error', 'This event is for General and Life members only.');
            redirect('/events/' . $slug);
        }

        $max = (int) $event['max_guests'];
        $adults = max(0, (int) input('adult_guests', 0));
        $children = max(0, (int) input('child_guests', 0));
        // Children 5 or under are free and don't count toward the guest limit,
        // but they do count as people (food, seating, capacity).
        $small = $max ? min(self::MAX_SMALL_CHILDREN, max(0, (int) input('small_children', 0))) : 0;
        if ($adults + $children > $max) {
            flash('error', $max ? "You can bring up to $max guest" . ($max > 1 ? 's' : '') . ' in total.' : 'This event doesn’t allow guests.');
            redirect('/events/' . $slug);
        }

        $existing = DB::one('SELECT * FROM event_registrations WHERE event_id = ? AND user_id = ?', [$event['id'], Auth::id()]);
        if ($existing && $existing['status'] !== 'cancelled') {
            flash('info', 'You are already registered for this event.');
            redirect('/events/' . $slug);
        }

        // Lock the event row so two people can't take the last seat at the same time.
        $pdo = DB::pdo();
        $pdo->beginTransaction();
        DB::query('SELECT id FROM events WHERE id = ? FOR UPDATE', [$event['id']]);
        $reason = $this->closedReason($event, $this->seatsTaken((int) $event['id']), 1 + $adults + $children + $small);
        if ($reason !== null) {
            $pdo->rollBack();
            flash('error', $reason);
            redirect('/events/' . $slug);
        }
        $due = self::amountDue($event, $type, $adults, $children);
        $row = [
            'attendee_type' => $type,
            'adult_guests'  => $adults,
            'child_guests'  => $children,
            'small_children' => $small,
            'status'        => $due > 0 ? 'awaiting_payment' : 'confirmed',
            'amount_due'    => $due,
            'note'          => mb_substr((string) input('note', ''), 0, 255) ?: null,
        ];
        if ($existing) {
            DB::update('event_registrations', $row + ['updated_at' => now()], 'id = :id', ['id' => $existing['id']]);
        } else {
            DB::insert('event_registrations', $row + ['event_id' => $event['id'], 'user_id' => Auth::id(), 'created_at' => now()]);
        }
        $pdo->commit();

        flash('success', $due > 0
            ? 'Your place is held. Please pay ' . money($due) . ' by bank transfer and submit the payment details to confirm it.'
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
        return (int) DB::value("SELECT COALESCE(SUM(1 + adult_guests + child_guests + small_children), 0) FROM event_registrations WHERE event_id = ? AND status <> 'cancelled'", [$eventId]);
    }

    /** Why registration is closed, or null if open for $seats more people. */
    private function closedReason(array $event, int $taken, int $seats): ?string
    {
        if ($event['status'] === 'cancelled') {
            return 'This event has been cancelled.';
        }
        if (strtotime((string) ($event['ends_at'] ?? $event['starts_at'])) < time() && strtotime($event['starts_at']) < time() - 6 * 3600) {
            return 'This event took place on ' . format_date($event['starts_at'], 'j F Y') . '. Registration is closed.';
        }
        if (strtotime($event['starts_at']) < time()) {
            return 'This event has already started.';
        }
        if ($event['rsvp_deadline'] && strtotime($event['rsvp_deadline']) < time()) {
            return 'Registration closed on ' . format_date($event['rsvp_deadline'], 'j M Y, g:i a') . '.';
        }
        if ($event['capacity'] !== null && $taken + $seats > (int) $event['capacity']) {
            return $taken >= (int) $event['capacity'] ? 'This event is full.' : 'Not enough places left for that many guests.';
        }
        return null;
    }

    // ------------------------------------------------------------------ admin (EC + admin)

    public function adminIndex(): void
    {
        $events = DB::all("SELECT e.*,
                (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status <> 'cancelled') AS regs,
                (SELECT COALESCE(SUM(1 + r.adult_guests + r.child_guests + r.small_children), 0) FROM event_registrations r WHERE r.event_id = e.id AND r.status <> 'cancelled') AS seats
            FROM events e ORDER BY e.starts_at DESC");
        view('admin/events/index', ['title' => 'Events', 'events' => $events], 'layouts/admin');
    }

    public function create(): void
    {
        view('admin/events/form', ['title' => 'New event', 'images' => [], 'photos' => [], 'event' => [
            'id' => null, 'title' => '', 'summary' => '', 'description' => '', 'recap' => '', 'venue' => '', 'starts_at' => '', 'ends_at' => '',
            'member_fee' => 0, 'nonmember_fee' => 0, 'adult_guest_fee' => 0, 'child_guest_fee' => 0, 'max_guests' => 0,
            'capacity' => '', 'rsvp_deadline' => '', 'status' => 'published', 'open_to_nonmembers' => 0,
        ]], 'layouts/admin');
    }

    public function edit(string $id): void
    {
        $event = DB::one('SELECT * FROM events WHERE id = ?', [(int) $id]) ?? abort(404);
        view('admin/events/form', ['title' => 'Edit event', 'event' => $event, 'images' => self::images((int) $event['id']), 'photos' => self::photos((int) $event['id']), 'attachments' => Attachments::for('event', (int) $event['id'])], 'layouts/admin');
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
        foreach (array_merge(self::images((int) $event['id']), self::photos((int) $event['id'])) as $img) {
            Upload::delete($img['path']);
        }
        Attachments::deleteAll('event', (int) $event['id']);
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
            fputcsv($out, ['Name', 'Email', 'Phone', 'Session', 'Type', 'Adult guests', 'Child guests (over 5)', 'Children 5 or under', 'People', 'Status', 'Amount due', 'Note', 'Registered']);
            foreach ($rows as $r) {
                csv_row($out, [
                    $r['full_name'], $r['email'], $r['phone'], $r['session'],
                    $r['attendee_type'] === 'member' ? 'Member' : 'Non-member',
                    $r['adult_guests'], $r['child_guests'], $r['small_children'], 1 + $r['adult_guests'] + $r['child_guests'] + $r['small_children'],
                    $r['status'], $r['amount_due'], $r['note'], $r['created_at'],
                ]);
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
            'title'           => 'required|max:200',
            'summary'         => 'max:400',
            'description'     => 'required|max:60000',
            'venue'           => 'max:255',
            'starts_at'       => 'required',
            'member_fee'      => 'between:0,1000000',
            'nonmember_fee'   => 'between:0,1000000',
            'adult_guest_fee' => 'between:0,1000000',
            'child_guest_fee' => 'between:0,1000000',
            'max_guests'      => 'between:0,20',
            'capacity'        => 'between:1,100000',
            'status'          => 'required|in:draft,published,cancelled',
        ], [
            'starts_at' => 'Start time', 'max_guests' => 'Guests per registration', 'member_fee' => 'Member fee',
            'nonmember_fee' => 'Non-member fee', 'adult_guest_fee' => 'Adult guest fee', 'child_guest_fee' => 'Child guest fee (over 5 years old)',
        ]);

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

        // New banner images (several at once).
        $existingImages = $existing ? self::images((int) $existing['id']) : [];
        $keptCount = count($existingImages) - count(array_intersect(
            array_column($existingImages, 'id'), array_map('intval', (array) ($data['delete_image'] ?? []))
        ));
        $newPaths = [];
        foreach (self::uploadedFiles('banners') as $file) {
            if ($keptCount + count($newPaths) >= self::MAX_IMAGES) {
                $v->addError('banners', 'An event can have up to ' . self::MAX_IMAGES . ' banner images.');
                break;
            }
            try {
                $newPaths[] = Upload::image($file, 'events', 2000);
            } catch (\RuntimeException $ex) {
                $v->addError('banners', $file['name'] . ': ' . $ex->getMessage());
            }
        }

        // Event photos (gallery), mostly added after the event.
        $existingPhotos = $existing ? self::photos((int) $existing['id']) : [];
        $keptPhotos = count($existingPhotos) - count(array_intersect(
            array_column($existingPhotos, 'id'), array_map('intval', (array) ($data['delete_photo'] ?? []))
        ));
        $newPhotos = [];
        foreach (self::uploadedFiles('photos') as $file) {
            if ($keptPhotos + count($newPhotos) >= self::MAX_PHOTOS) {
                $v->addError('photos', 'An event can have up to ' . self::MAX_PHOTOS . ' photos.');
                break;
            }
            try {
                $newPhotos[] = Upload::image($file, 'events', 1800);
            } catch (\RuntimeException $ex) {
                $v->addError('photos', $file['name'] . ': ' . $ex->getMessage());
            }
        }

        // PDF attachments (programme, circular, registration form...).
        $removePdfIds = (array) ($data['delete_attachment'] ?? []);
        $pdfs = [];
        if (!$v->fails()) {
            [$pdfs, $pdfErrors] = Attachments::fromRequest('attachments', Attachments::keptCount('event', $existing ? (int) $existing['id'] : null, $removePdfIds));
            if ($pdfErrors) {
                $v->addError('attachments', implode(' ', $pdfErrors));
            }
        }

        if ($v->fails()) {
            foreach ($newPhotos as $p) {
                Upload::delete($p);
            }
            foreach ($newPaths as $p) {
                Upload::delete($p);
            }
            Session::withInput($data, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect($existing ? '/admin/events/' . $existing['id'] . '/edit' : '/admin/events/new');
        }

        $fee = fn (string $k) => (int) ($data[$k] ?? 0);
        $row = [
            'title'              => trim((string) $data['title']),
            'summary'            => trim((string) ($data['summary'] ?? '')) ?: null,
            'description'        => trim((string) $data['description']),
            'recap'              => trim((string) ($data['recap'] ?? '')) ?: null,
            'venue'              => trim((string) ($data['venue'] ?? '')) ?: null,
            'starts_at'          => $starts,
            'ends_at'            => $ends,
            'rsvp_deadline'      => $deadline,
            'member_fee'         => $fee('member_fee'),
            'nonmember_fee'      => $fee('nonmember_fee'),
            'adult_guest_fee'    => $fee('adult_guest_fee'),
            'child_guest_fee'    => $fee('child_guest_fee'),
            'max_guests'         => (int) ($data['max_guests'] ?? 0),
            'capacity'           => ($data['capacity'] ?? '') === '' ? null : (int) $data['capacity'],
            'open_to_nonmembers' => empty($data['open_to_nonmembers']) ? 0 : 1,
            'status'             => $data['status'],
        ];

        if ($existing) {
            $eventId = (int) $existing['id'];
            DB::update('events', $row + ['updated_at' => now()], 'id = :id', ['id' => $eventId]);
        } else {
            $eventId = DB::insert('events', $row + ['slug' => make_slug($row['title'], 'events'), 'created_by' => Auth::id(), 'created_at' => now()]);
        }

        $this->saveImages($eventId, $existingImages, $data, $newPaths);
        $this->savePhotos($eventId, $existingPhotos, $data, $newPhotos);
        Attachments::removeTicked('event', $eventId, $removePdfIds);
        Attachments::attach('event', $eventId, $pdfs, Auth::id());
        flash('success', 'Event saved.' . ($newPaths ? ' Adjust the visible area of the new banner' . (count($newPaths) > 1 ? 's' : '') . ' below if needed.' : ''));
        redirect($newPaths ? '/admin/events/' . $eventId . '/edit#banners' : '/admin/events');
    }

    /** Update visible area / order of existing banners, delete ticked ones, add new uploads at the end. */
    private function saveImages(int $eventId, array $existingImages, array $data, array $newPaths): void
    {
        $delete = array_map('intval', (array) ($data['delete_image'] ?? []));
        $clamp = fn ($x, float $lo, float $hi, float $def) => is_numeric($x) ? max($lo, min($hi, (float) $x)) : $def;
        $maxSort = 0;
        foreach ($existingImages as $img) {
            $id = (int) $img['id'];
            if (in_array($id, $delete, true)) {
                Upload::delete($img['path']);
                DB::query('DELETE FROM event_images WHERE id = ? AND event_id = ?', [$id, $eventId]);
                continue;
            }
            $sort = (int) ($data['image_sort'][$id] ?? $img['sort_order']);
            $maxSort = max($maxSort, $sort);
            DB::update('event_images', [
                'focus_x'    => $clamp($data['image_x'][$id] ?? null, 0, 100, (float) $img['focus_x']),
                'focus_y'    => $clamp($data['image_y'][$id] ?? null, 0, 100, (float) $img['focus_y']),
                'zoom'       => $clamp($data['image_zoom'][$id] ?? null, 1, 3, (float) $img['zoom']),
                'sort_order' => $sort,
            ], 'id = :id AND event_id = :e', ['id' => $id, 'e' => $eventId]);
        }
        foreach ($newPaths as $path) {
            DB::insert('event_images', ['event_id' => $eventId, 'path' => $path, 'sort_order' => ++$maxSort, 'created_at' => now()]);
        }
    }

    /** Captions / order of gallery photos, delete ticked ones, add new uploads at the end. */
    private function savePhotos(int $eventId, array $existing, array $data, array $newPaths): void
    {
        $delete = array_map('intval', (array) ($data['delete_photo'] ?? []));
        $maxSort = 0;
        foreach ($existing as $ph) {
            $id = (int) $ph['id'];
            if (in_array($id, $delete, true)) {
                Upload::delete($ph['path']);
                DB::query('DELETE FROM event_photos WHERE id = ? AND event_id = ?', [$id, $eventId]);
                continue;
            }
            $sort = (int) ($data['photo_sort'][$id] ?? $ph['sort_order']);
            $maxSort = max($maxSort, $sort);
            DB::update('event_photos', [
                'caption'    => mb_substr(trim((string) ($data['photo_caption'][$id] ?? '')), 0, 200) ?: null,
                'sort_order' => $sort,
            ], 'id = :id AND event_id = :e', ['id' => $id, 'e' => $eventId]);
        }
        foreach ($newPaths as $path) {
            DB::insert('event_photos', ['event_id' => $eventId, 'path' => $path, 'sort_order' => ++$maxSort, 'created_at' => now()]);
        }
    }

    /** Normalise a multiple file input into a list of single-file arrays. */
    private static function uploadedFiles(string $field): array
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || !is_array($f['name'])) {
            return [];
        }
        $out = [];
        foreach ($f['name'] as $i => $name) {
            if ($name === '' || ($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = ['name' => $name, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
        return $out;
    }
}
