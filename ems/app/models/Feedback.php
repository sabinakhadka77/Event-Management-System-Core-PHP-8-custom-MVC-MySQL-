<?php
class Feedback
{
    public static function summary(int $eventId): array
    {
        $r = Database::one('SELECT COUNT(*) n, COALESCE(ROUND(AVG(rating),1),0) avg FROM feedback WHERE event_id=?', [$eventId]);
        return ['count' => (int)$r['n'], 'avg' => (float)$r['avg']];
    }
    public static function list(int $eventId, int $n = 20): array
    {
        return Database::all("SELECT f.rating, f.comment, f.created_at, u.name FROM feedback f JOIN users u ON u.id=f.user_id
            WHERE f.event_id=? ORDER BY f.id DESC LIMIT $n", [$eventId]);
    }
    public static function mine(int $eventId, int $userId): ?array { return Database::one('SELECT * FROM feedback WHERE event_id=? AND user_id=?', [$eventId, $userId]); }

    /** Only participants marked present at a finished event may review it. */
    public static function eligible(array $event, int $userId): bool
    {
        if (strtotime($event['end_datetime']) > time() || $event['event_status'] === 'cancelled') return false;
        return (bool)Database::value("SELECT 1 FROM registrations WHERE event_id=? AND user_id=? AND status='registered' AND attendance_status='present'", [$event['id'], $userId]);
    }
}
