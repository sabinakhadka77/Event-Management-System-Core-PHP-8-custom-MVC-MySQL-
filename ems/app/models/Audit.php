<?php
class Audit
{
    public static function log(string $action, ?string $type = null, ?int $id = null, ?string $details = null, ?int $userId = null): void
    {
        try {
            Database::exec('INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?,?,?,?,?,?)',
                [$userId ?? Auth::id(), $action, $type, $id, $details ? mb_substr($details, 0, 500) : null, client_ip()]);
        } catch (Throwable $e) { error_log('Audit failure: ' . $e->getMessage()); }
    }

    public static function search(array $f, int $page, int $per = 25): array
    {
        $w = ['1=1']; $p = [];
        if (!empty($f['action'])) { $w[] = 'a.action LIKE ?'; $p[] = $f['action'] . '%'; }
        if (!empty($f['user']))   { $w[] = '(u.name LIKE ? OR u.email LIKE ?)'; $p[] = "%{$f['user']}%"; $p[] = "%{$f['user']}%"; }
        if (!empty($f['from']))   { $w[] = 'a.created_at >= ?'; $p[] = $f['from'] . ' 00:00:00'; }
        if (!empty($f['to']))     { $w[] = 'a.created_at <= ?'; $p[] = $f['to'] . ' 23:59:59'; }
        $where = implode(' AND ', $w);
        $total = (int)Database::value("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id WHERE $where", $p);
        $off = ($page - 1) * $per;
        $rows = Database::all("SELECT a.*, u.name AS user_name, u.email AS user_email FROM audit_logs a
            LEFT JOIN users u ON u.id=a.user_id WHERE $where ORDER BY a.id DESC LIMIT $per OFFSET $off", $p);
        return ['rows' => $rows, 'total' => $total, 'pages' => max(1, (int)ceil($total / $per))];
    }
}
