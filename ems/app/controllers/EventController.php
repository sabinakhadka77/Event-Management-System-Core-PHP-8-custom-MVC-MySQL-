<?php
class EventController extends Controller
{
    public function index(): void
    {
        $f = [
            'public' => true,
            'q' => mb_substr($this->input('q'), 0, 100),
            'category' => (int)$this->input('category') ?: '',
            'from' => $this->validDate($this->input('from')),
            'to' => $this->validDate($this->input('to')),
            'when' => in_array($this->input('when', 'upcoming'), ['upcoming', 'open', 'past', 'all'], true) ? $this->input('when', 'upcoming') : 'upcoming',
        ];
        $page = max(1, (int)$this->input('page', 1));
        $res = Event::search($f, $page, 9);
        $this->view('events/index', ['title' => 'Browse events', 'events' => $res['rows'], 'pages' => $res['pages'],
            'total' => $res['total'], 'page' => $page, 'f' => $f, 'categories' => Category::all()]);
    }

    public function show(int $id): void
    {
        $e = Event::find($id);
        // Unpublished events are visible only to their organizer and admins.
        if (!$e || ($e['publication_status'] !== 'published' && !(Auth::is('admin') || (Auth::is('organizer') && (int)$e['organizer_id'] === Auth::id()))))
            $this->abort(404);
        $reg = Auth::is('participant') ? Registration::forUserEvent($id, Auth::id()) : null;
        $this->view('events/show', ['title' => $e['title'], 'e' => $e, 'reg' => $reg, 'blocker' => Registration::eventBlocker($e),
            'fb' => Feedback::summary($id), 'reviews' => Feedback::list($id),
            'canReview' => Auth::is('participant') && Feedback::eligible($e, Auth::id()), 'myReview' => Auth::is('participant') ? Feedback::mine($id, Auth::id()) : null]);
    }

    private function validDate(string $d): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : '';
    }

    public function feedback(int $id): void
    {
        $e = Event::find($id) ?? $this->abort(404);
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = mb_substr($this->post('comment'), 0, 1000);
        if (!Feedback::eligible($e, Auth::id())) flash('error', 'Only attendees can review an event after it has ended.');
        elseif ($rating < 1 || $rating > 5) flash('error', 'Choose a rating from 1 to 5.');
        elseif (Feedback::mine($id, Auth::id())) flash('error', 'You have already reviewed this event.');
        else {
            Database::exec('INSERT INTO feedback (event_id, user_id, rating, comment) VALUES (?,?,?,?)', [$id, Auth::id(), $rating, $comment ?: null]);
            Audit::log('feedback.created', 'event', $id, "rating $rating");
            flash('success', 'Thanks for your feedback!');
        }
        redirect("events/$id");
    }

    /** iCalendar download so attendees can add the event to their calendar. */
    public function calendar(int $id): void
    {
        $e = Event::find($id);
        if (!$e || $e['publication_status'] !== 'published') $this->abort(404);
        $esc = fn($t) => str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], $t);
        $f = fn($d) => gmdate('Ymd\THis\Z', strtotime($d));
        $ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//EventHub//EN\r\nBEGIN:VEVENT\r\n"
            . "UID:event-{$e['id']}@eventhub.local\r\nDTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n"
            . "DTSTART:" . $f($e['start_datetime']) . "\r\nDTEND:" . $f($e['end_datetime']) . "\r\n"
            . "SUMMARY:" . $esc($e['title']) . "\r\nLOCATION:" . $esc($e['venue']) . "\r\n"
            . "DESCRIPTION:" . $esc(mb_substr($e['description'], 0, 500)) . "\r\n"
            . ($e['event_status'] === 'cancelled' ? "STATUS:CANCELLED\r\n" : '') . "END:VEVENT\r\nEND:VCALENDAR\r\n";
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="event-' . $e['id'] . '.ics"');
        echo $ics;
        exit;
    }
}
