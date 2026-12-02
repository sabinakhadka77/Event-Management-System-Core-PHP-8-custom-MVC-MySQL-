<?php
class RegistrationController extends Controller
{
    public function register(int $eventId): void
    {
        try {
            $r = Registration::register($eventId, Auth::id());
            Audit::log('registration.' . $r['status'], 'registration', $r['id'], "Event #$eventId");
            flash($r['status'] === 'registered' ? 'success' : 'info', $r['status'] === 'registered'
                ? 'You are registered! Your ticket is under My Registrations.'
                : 'The event is full - you have been added to the waiting list.');
        } catch (RegistrationException $e) {
            flash('error', $e->getMessage());
        }
        redirect("events/$eventId");
    }

    public function mine(): void
    {
        $this->view('participant/registrations', ['title' => 'My registrations', 'regs' => Registration::forUser(Auth::id())]);
    }

    public function cancel(int $id): void
    {
        try {
            Registration::cancel($id, Auth::id());
            Audit::log('registration.cancelled', 'registration', $id);
            flash('success', 'Your registration has been cancelled.');
        } catch (RegistrationException $e) {
            flash('error', $e->getMessage());
        }
        redirect('my/registrations');
    }

    public function ticket(int $id): void
    {
        $r = Database::one("SELECT r.*, e.title, e.venue, e.start_datetime, e.end_datetime, u.name, u.email FROM registrations r
            JOIN events e ON e.id=r.event_id JOIN users u ON u.id=r.user_id WHERE r.id=? AND r.user_id=?", [$id, Auth::id()]);
        if (!$r) $this->abort(404);
        if ($r['status'] !== 'registered') { flash('error', 'Tickets are only issued for confirmed registrations.'); redirect('my/registrations'); }
        $this->view('participant/ticket', ['title' => 'Ticket', 'r' => $r], 'plain');
    }
}
