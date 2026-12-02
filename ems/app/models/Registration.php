<?php
class RegistrationException extends Exception {}

class Registration
{
    public static function ticketCode(): string
    {
        do { $c = strtoupper(bin2hex(random_bytes(5))); }
        while (Database::value('SELECT 1 FROM registrations WHERE ticket_code=?', [$c]));
        return $c;
    }

    /** Move waitlisted participants (oldest first) into free seats. Call INSIDE a transaction holding the event lock. */
    public static function promoteWaitlist(int $eventId): int
    {
        $e = Database::one('SELECT title, capacity FROM events WHERE id=?', [$eventId]);
        $taken = (int)Database::value("SELECT COUNT(*) FROM registrations WHERE event_id=? AND status='registered'", [$eventId]);
        $n = 0;
        while ($taken < (int)$e['capacity']) {
            $w = Database::one("SELECT id, user_id FROM registrations WHERE event_id=? AND status='waitlisted' ORDER BY registered_at, id LIMIT 1 FOR UPDATE", [$eventId]);
            if (!$w) break;
            Database::exec("UPDATE registrations SET status='registered' WHERE id=?", [$w['id']]);
            Database::exec("INSERT INTO registration_history (registration_id, action, note) VALUES (?, 'promoted', 'Seat became available')", [$w['id']]);
            Notification::add((int)$w['user_id'], "Good news! A seat opened up - you're now registered for \"{$e['title']}\".", 'my/registrations');
            $taken++; $n++;
        }
        return $n;
    }

    /** Used after an organizer raises capacity. */
    public static function promoteWaitlistLocked(int $eventId): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            Database::one('SELECT id FROM events WHERE id=? FOR UPDATE', [$eventId]);
            $n = self::promoteWaitlist($eventId);
            $pdo->commit();
            return $n;
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    }

    /** Business rules for whether an event currently accepts registration. Returns error text or null. */
    public static function eventBlocker(array $e): ?string
    {
        $now = time();
        if ($e['publication_status'] !== 'published') return 'This event is not open to the public.';
        if ($e['event_status'] === 'cancelled') return 'This event has been cancelled.';
        if ($e['event_status'] === 'completed' || strtotime($e['end_datetime']) < $now) return 'This event has already finished.';
        if (strtotime($e['start_datetime']) <= $now) return 'This event has already started.';
        if ($now < strtotime($e['registration_opens_at'])) return 'Registration opens on ' . fmt_dt($e['registration_opens_at']) . '.';
        if ($now > strtotime($e['registration_closes_at'])) return 'Registration closed on ' . fmt_dt($e['registration_closes_at']) . '.';
        return null;
    }

    private static function hist(int $regId, string $action, ?int $by, ?string $note = null): void
    {
        Database::exec('INSERT INTO registration_history (registration_id, action, performed_by, note) VALUES (?,?,?,?)', [$regId, $action, $by, $note]);
    }

    private static function taken(int $eventId): int
    {
        return (int)Database::value("SELECT COUNT(*) FROM registrations WHERE event_id=? AND status='registered'", [$eventId]);
    }

    /**
     * Register a participant. The event row is locked (SELECT ... FOR UPDATE) so concurrent
     * requests for the same event are serialised: the capacity check and insert are atomic.
     * When the event is full the participant joins the waitlist instead.
     * The UNIQUE(event_id,user_id) key is the final guard against duplicates.
     * Returns ['id' => registrationId, 'status' => 'registered'|'waitlisted'].
     */
    public static function register(int $eventId, int $userId): array
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $e = Database::one('SELECT * FROM events WHERE id=? FOR UPDATE', [$eventId]);
            if (!$e) throw new RegistrationException('Event not found.');
            if ($msg = self::eventBlocker($e)) throw new RegistrationException($msg);

            $status = self::taken($eventId) >= (int)$e['capacity'] ? 'waitlisted' : 'registered';
            $existing = Database::one('SELECT * FROM registrations WHERE event_id=? AND user_id=? FOR UPDATE', [$eventId, $userId]);
            if ($existing) {
                if ($existing['status'] !== 'cancelled') throw new RegistrationException('You are already ' . $existing['status'] . ' for this event.');
                Database::exec("UPDATE registrations SET status=?, registered_at=NOW(), cancelled_at=NULL,
                    attendance_status='pending', attendance_marked_at=NULL, attendance_marked_by=NULL WHERE id=?", [$status, $existing['id']]);
                $id = (int)$existing['id'];
                self::hist($id, $status === 'registered' ? 're-registered' : 'waitlisted', $userId);
            } else {
                $id = Database::insert('INSERT INTO registrations (event_id, user_id, status, ticket_code) VALUES (?,?,?,?)', [$eventId, $userId, $status, self::ticketCode()]);
                self::hist($id, $status, $userId);
            }
            $pdo->commit();
            return ['id' => $id, 'status' => $status];
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($ex->getCode() === '23000') throw new RegistrationException('You are already registered for this event.');
            throw $ex;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $ex;
        }
    }

    /** Whether a participant may cancel; returns [bool, reason]. */
    public static function cancellable(array $r): array
    {
        if ($r['status'] === 'cancelled') return [false, 'Already cancelled.'];
        if ($r['event_status'] === 'cancelled') return [false, 'Event was cancelled.'];
        if ($r['status'] === 'waitlisted') return strtotime($r['start_datetime']) > time() ? [true, ''] : [false, 'Event already started.'];
        $cutoff = strtotime($r['start_datetime']) - config('registration.cancel_cutoff_hours') * 3600;
        if (time() > $cutoff) return [false, 'Cancellation closed ' . config('registration.cancel_cutoff_hours') . 'h before the event.'];
        return [true, ''];
    }

    public static function cancel(int $regId, int $actorId, bool $staff = false): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $ev = Database::value('SELECT event_id FROM registrations WHERE id=?', [$regId]);
            if (!$ev) throw new RegistrationException('Registration not found.');
            $e = Database::one('SELECT capacity FROM events WHERE id=? FOR UPDATE', [$ev]);      // lock event first (same order as register)
            $r = Database::one('SELECT r.*, e.start_datetime, e.end_datetime, e.event_status FROM registrations r
                JOIN events e ON e.id=r.event_id WHERE r.id=? FOR UPDATE', [$regId]);
            if (!$r || (!$staff && (int)$r['user_id'] !== $actorId)) throw new RegistrationException('Registration not found.');
            if ($staff) {
                if ($r['status'] === 'cancelled') throw new RegistrationException('Registration is already cancelled.');
                if (strtotime($r['end_datetime']) < time()) throw new RegistrationException('Cannot cancel a registration for a finished event.');
            } else {
                [$ok, $why] = self::cancellable($r);
                if (!$ok) throw new RegistrationException($why);
            }
            Database::exec("UPDATE registrations SET status='cancelled', cancelled_at=NOW(), attendance_status='pending' WHERE id=?", [$regId]);
            self::hist($regId, $staff ? 'cancelled_by_staff' : 'cancelled', $actorId);
            if ($r['event_status'] !== 'cancelled') self::promoteWaitlist((int)$ev);
            $pdo->commit();
        } catch (Throwable $t) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $t;
        }
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT r.*, e.organizer_id, e.title, e.start_datetime, e.end_datetime, e.event_status, u.name AS user_name
            FROM registrations r JOIN events e ON e.id=r.event_id JOIN users u ON u.id=r.user_id WHERE r.id=?', [$id]);
    }

    public static function forUserEvent(int $eventId, int $userId): ?array
    {
        return Database::one('SELECT * FROM registrations WHERE event_id=? AND user_id=?', [$eventId, $userId]);
    }

    public static function forUser(int $userId): array
    {
        return Database::all("SELECT r.*, e.title, e.venue, e.start_datetime, e.end_datetime, e.event_status, e.image,
            e.publication_status, c.name AS category_name FROM registrations r
            JOIN events e ON e.id=r.event_id JOIN categories c ON c.id=e.category_id
            WHERE r.user_id=? ORDER BY e.start_datetime DESC", [$userId]);
    }

    public static function history(int $regId): array
    {
        return Database::all('SELECT h.*, u.name AS actor FROM registration_history h LEFT JOIN users u ON u.id=h.performed_by
            WHERE h.registration_id=? ORDER BY h.id', [$regId]);
    }

    public static function forEvent(int $eventId, string $status = ''): array
    {
        $w = $status && in_array($status, ['registered', 'waitlisted', 'cancelled'], true) ? ' AND r.status=' . Database::pdo()->quote($status) : '';
        return Database::all("SELECT r.*, u.name, u.email, u.phone FROM registrations r JOIN users u ON u.id=r.user_id
            WHERE r.event_id=? $w ORDER BY FIELD(r.status,'registered','waitlisted','cancelled'), r.registered_at ASC", [$eventId]);
    }

    /** Mark attendance. Allowed only for active registrations once the event has started. */
    /** Check-in by ticket code (organizer/admin scans or types the code). */
    public static function checkIn(int $eventId, string $code, int $actorId): array
    {
        $r = Database::one('SELECT r.id, u.name FROM registrations r JOIN users u ON u.id=r.user_id WHERE r.event_id=? AND r.ticket_code=?',
            [$eventId, strtoupper(trim($code))]);
        if (!$r) throw new RegistrationException('No ticket with that code for this event.');
        self::markAttendance((int)$r['id'], 'present', $actorId);
        return $r;
    }

    public static function markAttendance(int $regId, string $state, int $actorId): void
    {
        if (!in_array($state, ['present', 'absent', 'pending'], true)) throw new RegistrationException('Invalid attendance value.');
        $r = self::find($regId);
        if (!$r) throw new RegistrationException('Registration not found.');
        if ($r['status'] !== 'registered') throw new RegistrationException('Cancelled registrations cannot be marked.');
        if ($r['event_status'] === 'cancelled') throw new RegistrationException('Event was cancelled.');
        if (strtotime($r['start_datetime']) > time()) throw new RegistrationException('Attendance can only be marked once the event has started.');
        Database::exec('UPDATE registrations SET attendance_status=?, attendance_marked_at=NOW(), attendance_marked_by=? WHERE id=?', [$state, $actorId, $regId]);
        Database::exec('INSERT INTO registration_history (registration_id, action, performed_by) VALUES (?,?,?)', [$regId, $state, $actorId]);
    }

    public static function search(array $f, int $page, int $per = 20): array
    {
        $w = ['1=1']; $p = [];
        if (!empty($f['q'])) { $w[] = '(u.name LIKE ? OR u.email LIKE ? OR e.title LIKE ?)'; array_push($p, "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%"); }
        if (!empty($f['event'])) { $w[] = 'r.event_id=?'; $p[] = (int)$f['event']; }
        if (!empty($f['status']) && in_array($f['status'], ['registered', 'waitlisted', 'cancelled'], true)) { $w[] = 'r.status=?'; $p[] = $f['status']; }
        if (!empty($f['attendance']) && in_array($f['attendance'], ['pending', 'present', 'absent'], true)) { $w[] = "r.status='registered' AND r.attendance_status=?"; $p[] = $f['attendance']; }
        $where = implode(' AND ', $w);
        $base = "FROM registrations r JOIN users u ON u.id=r.user_id JOIN events e ON e.id=r.event_id WHERE $where";
        $total = (int)Database::value("SELECT COUNT(*) $base", $p);
        $off = ($page - 1) * $per;
        $rows = Database::all("SELECT r.*, u.name, u.email, e.title, e.start_datetime, e.event_status $base ORDER BY r.registered_at DESC LIMIT $per OFFSET $off", $p);
        return ['rows' => $rows, 'total' => $total, 'pages' => max(1, (int)ceil($total / $per))];
    }

    public static function eventSummary(int $eventId): array
    {
        $r = Database::one("SELECT COUNT(*) total, SUM(status='registered') active, SUM(status='cancelled') cancelled, SUM(status='waitlisted') waitlisted,
            SUM(status='registered' AND attendance_status='present') present, SUM(status='registered' AND attendance_status='absent') absent,
            SUM(status='registered' AND attendance_status='pending') pending FROM registrations WHERE event_id=?", [$eventId]);
        return array_map(fn($x) => (int)$x, $r);
    }
}
