<?php
class Notification
{
    public static function add(int $userId, string $msg, ?string $link = null): void
    {
        Database::exec('INSERT INTO notifications (user_id, message, link) VALUES (?,?,?)', [$userId, mb_substr($msg, 0, 255), $link]);
    }
    public static function unread(int $userId): int { return (int)Database::value('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL', [$userId]); }
    public static function recent(int $userId, int $n = 50): array { return Database::all("SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT $n", [$userId]); }
    public static function markAllRead(int $userId): void { Database::exec('UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL', [$userId]); }
}
