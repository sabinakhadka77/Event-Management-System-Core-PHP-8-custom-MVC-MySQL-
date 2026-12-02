<?php
/** Event management for organizers (own events only) and admins (all events). */
class ManageController extends Controller
{
    private function ownEvent(int $id): array
    {
        $e = Event::find($id);
        if (!$e) $this->abort(404);
        if (Auth::is('organizer') && (int)$e['organizer_id'] !== Auth::id()) {
            Audit::log('access.denied', 'event', $id, 'Organizer tried to access another organizer\'s event');
            $this->abort(403);
        }
        return $e;
    }

    public function dashboard(): void
    {
        $uid = Auth::id();
        $upcoming = Event::search(['organizer_id' => $uid, 'when' => 'upcoming'], 1, 5)['rows'];
        $recent = Database::all("SELECT r.registered_at, r.status, u.name, e.title, e.id AS event_id FROM registrations r
            JOIN events e ON e.id=r.event_id JOIN users u ON u.id=r.user_id WHERE e.organizer_id=? ORDER BY r.id DESC LIMIT 8", [$uid]);
        [$dl, $dv] = Chart::dailySeries(Database::all("SELECT DATE(r.registered_at) d, COUNT(*) c FROM registrations r JOIN events e ON e.id=r.event_id
            WHERE e.organizer_id=? AND r.registered_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY d", [$uid]), 14);
        $mix = array_map('intval', Database::one("SELECT COALESCE(SUM(r.status='registered'),0) registered, COALESCE(SUM(r.status='waitlisted'),0) waitlisted, COALESCE(SUM(r.status='cancelled'),0) cancelled
            FROM registrations r JOIN events e ON e.id=r.event_id WHERE e.organizer_id=?", [$uid]));
        $seats = Database::one("SELECT COALESCE(SUM(capacity),0) cap, COALESCE(SUM(" . Event::COUNT . "),0) used FROM events e WHERE e.organizer_id=? AND e.event_status='scheduled' AND e.end_datetime >= NOW()", [$uid]);
        $this->view('manage/dashboard', ['title' => 'Organizer dashboard', 'stats' => Event::stats($uid), 'upcoming' => $upcoming, 'recent' => $recent,
            'dailyLabels' => $dl, 'dailyVals' => $dv, 'mix' => $mix, 'seats' => array_map('intval', $seats)]);
    }

    public function events(): void
    {
        $f = ['q' => $this->input('q'), 'publication' => $this->input('publication'), 'status' => $this->input('status'),
              'category' => (int)$this->input('category') ?: '', 'when' => 'all'];
        if (Auth::is('organizer')) $f['organizer_id'] = Auth::id();
        $page = max(1, (int)$this->input('page', 1));
        $res = Event::search($f, $page, 12);
        $this->view('manage/events', ['title' => Auth::is('admin') ? 'All events' : 'My events', 'events' => $res['rows'], 'pages' => $res['pages'],
            'page' => $page, 'f' => $f, 'categories' => Category::all()]);
    }

    public function create(): void
    {
        $this->view('manage/form', ['title' => 'Create event', 'e' => null, 'categories' => Category::all(), 'organizers' => Auth::is('admin') ? User::organizers() : []]);
    }

    public function store(): void
    {
        [$d, $errors] = Event::validate($_POST);
        $d['organizer_id'] = Auth::id();
        if (Auth::is('admin')) {
            $oid = (int)($_POST['organizer_id'] ?? 0);
            $o = User::find($oid);
            if (!$o || !in_array($o['role'], ['organizer', 'admin'], true)) $errors['organizer_id'] = 'Select a valid organizer.';
            else $d['organizer_id'] = $oid;
        }
        [$img, $imgErr] = Event::handleUpload($_FILES['image'] ?? []);
        if ($imgErr) $errors['image'] = $imgErr;
        if ($errors) { Event::deleteImage($img); $this->failWith($_POST, $errors, 'manage/events/create'); }
        $d['image'] = $img;
        $d['publication_status'] = ($this->post('action') === 'publish') ? 'published' : 'draft';
        $id = Event::create($d);
        Audit::log('event.created', 'event', $id, $d['title'] . " ({$d['publication_status']})");
        flash('success', $d['publication_status'] === 'published' ? 'Event created and published.' : 'Event saved as draft.');
        redirect("manage/events/$id/edit");
    }

    public function edit(int $id): void
    {
        $e = $this->ownEvent($id);
        $this->view('manage/form', ['title' => 'Edit event', 'e' => $e, 'categories' => Category::all(), 'organizers' => Auth::is('admin') ? User::organizers() : [],
            'summary' => Registration::eventSummary($id)]);
    }

    public function update(int $id): void
    {
        $e = $this->ownEvent($id);
        if (in_array($e['effective_status'], ['cancelled', 'completed'], true)) {
            flash('error', 'Cancelled or completed events cannot be edited.');
            redirect("manage/events/$id/edit");
        }
        [$d, $errors] = Event::validate($_POST, $e);
        if (Auth::is('admin')) {
            $oid = (int)($_POST['organizer_id'] ?? $e['organizer_id']);
            $o = User::find($oid);
            if (!$o || !in_array($o['role'], ['organizer', 'admin'], true)) $errors['organizer_id'] = 'Select a valid organizer.';
            else $d['organizer_id'] = $oid;
        }
        [$img, $imgErr] = Event::handleUpload($_FILES['image'] ?? []);
        if ($imgErr) $errors['image'] = $imgErr;
        if ($errors) { Event::deleteImage($img); $this->failWith($_POST, $errors, "manage/events/$id/edit"); }
        if ($img) { $d['image'] = $img; Event::deleteImage($e['image']); }
        elseif (!empty($_POST['remove_image'])) { $d['image'] = null; Event::deleteImage($e['image']); }
        Event::update($id, $d);
        $promoted = Registration::promoteWaitlistLocked($id);     // capacity may have increased
        Audit::log('event.updated', 'event', $id, $d['title'] . ($promoted ? " ($promoted promoted from waitlist)" : ''));
        flash('success', 'Event updated.');
        redirect("manage/events/$id/edit");
    }

    public function publish(int $id): void
    {
        $e = $this->ownEvent($id);
        if ($e['effective_status'] !== 'scheduled') flash('error', 'Only upcoming scheduled events can be published.');
        else { Event::setPublication($id, 'published'); Audit::log('event.published', 'event', $id); flash('success', 'Event published.'); }
        $this->back("manage/events");
    }

    public function unpublish(int $id): void
    {
        $e = $this->ownEvent($id);
        if ((int)$e['registered_count'] > 0) flash('error', 'Cannot unpublish an event that already has registrations. Cancel it instead.');
        else { Event::setPublication($id, 'draft'); Audit::log('event.unpublished', 'event', $id); flash('success', 'Event moved back to draft.'); }
        $this->back("manage/events");
    }

    public function cancel(int $id): void
    {
        $e = $this->ownEvent($id);
        if (in_array($e['effective_status'], ['cancelled', 'completed'], true)) flash('error', 'This event cannot be cancelled.');
        else {
            Event::setStatus($id, 'cancelled');
            foreach (Database::all("SELECT user_id FROM registrations WHERE event_id=? AND status IN ('registered','waitlisted')", [$id]) as $r) {
                Notification::add((int)$r['user_id'], "Event cancelled: \"{$e['title']}\".", "events/$id");
                $u = User::find((int)$r['user_id']);
                Mailer::send($u['email'], 'Event cancelled: ' . $e['title'], "Hi {$u['name']},\n\nUnfortunately \"{$e['title']}\" has been cancelled by the organizer.");
            }
            Audit::log('event.cancelled', 'event', $id, $e['title'] . ' (' . $e['registered_count'] . ' registrations affected)');
            flash('success', 'Event cancelled. Registration is now closed.');
        }
        $this->back("manage/events");
    }

    public function participants(int $id): void
    {
        $e = $this->ownEvent($id);
        $status = $this->input('status', 'registered');
        $this->view('manage/participants', ['title' => 'Participants', 'e' => $e, 'regs' => Registration::forEvent($id, $status),
            'summary' => Registration::eventSummary($id), 'status' => $status, 'started' => strtotime($e['start_datetime']) <= time()]);
    }

    public function attendance(int $regId): void
    {
        $r = Registration::find($regId);
        if (!$r) $this->abort(404);
        $this->ownEvent((int)$r['event_id']);
        try {
            Registration::markAttendance($regId, $this->post('state'), Auth::id());
            Audit::log('attendance.marked', 'registration', $regId, $this->post('state'));
            flash('success', $r['user_name'] . ' marked ' . $this->post('state') . '.');
        } catch (RegistrationException $ex) { flash('error', $ex->getMessage()); }
        $this->back("manage/events/{$r['event_id']}/participants");
    }

    public function attendanceBulk(int $eventId): void
    {
        $this->ownEvent($eventId);
        $state = $this->post('state');
        $ids = array_filter(array_map('intval', (array)($_POST['reg'] ?? [])));
        $ok = 0; $err = null;
        foreach ($ids as $rid) {
            $r = Registration::find($rid);
            if (!$r || (int)$r['event_id'] !== $eventId) continue;      // never trust posted ids
            try { Registration::markAttendance($rid, $state, Auth::id()); $ok++; }
            catch (RegistrationException $ex) { $err = $ex->getMessage(); }
        }
        if ($ok) { Audit::log('attendance.bulk', 'event', $eventId, "$ok marked $state"); flash('success', "$ok participant(s) marked $state."); }
        if ($err && !$ok) flash('error', $err);
        if (!$ids) flash('warning', 'Select at least one participant.');
        redirect("manage/events/$eventId/participants");
    }

    public function checkin(int $eventId): void
    {
        $this->ownEvent($eventId);
        try {
            $r = Registration::checkIn($eventId, $this->post('code'), Auth::id());
            Audit::log('attendance.checkin', 'registration', (int)$r['id'], 'by ticket code');
            flash('success', 'Checked in: ' . $r['name']);
        } catch (RegistrationException $ex) { flash('error', $ex->getMessage()); }
        redirect("manage/events/$eventId/participants");
    }

    public function report(int $id): void
    {
        $e = $this->ownEvent($id);
        $this->view('manage/report', ['title' => 'Report: ' . $e['title'], 'e' => $e, 'summary' => Registration::eventSummary($id),
            'regs' => Registration::forEvent($id),
            'timeline' => Database::all("SELECT DATE(registered_at) d, COUNT(*) c FROM registrations WHERE event_id=? GROUP BY DATE(registered_at) ORDER BY d", [$id])]);
    }

    public function export(int $id): void
    {
        $e = $this->ownEvent($id);
        Audit::log('report.exported', 'event', $id);
        $rows = array_map(fn($r) => [$r['name'], $r['email'], $r['phone'], $r['status'], $r['status'] === 'registered' ? $r['attendance_status'] : '—', $r['registered_at'], $r['cancelled_at']],
            Registration::forEvent($id));
        $this->csv('event-' . $id . '-participants.csv', ['Name', 'Email', 'Phone', 'Registration', 'Attendance', 'Registered at', 'Cancelled at'], $rows);
    }
}
