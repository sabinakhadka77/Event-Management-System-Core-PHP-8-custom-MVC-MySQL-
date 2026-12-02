<?php
class User
{
    public static function find(int $id): ?array { return Database::one('SELECT * FROM users WHERE id = ?', [$id]); }
    public static function findByEmail(string $e): ?array { return Database::one('SELECT * FROM users WHERE email = ?', [$e]); }
    public static function emailTaken(string $email, int $exceptId = 0): bool
    {
        return (bool)Database::value('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $exceptId]);
    }

    public static function create(array $d): int
    {
        return Database::insert('INSERT INTO users (name,email,password_hash,role,phone,organization,status) VALUES (?,?,?,?,?,?,?)', [
            $d['name'], $d['email'], password_hash($d['password'], PASSWORD_DEFAULT), $d['role'],
            $d['phone'] ?: null, $d['organization'] ?? null, $d['status'] ?? 'active']);
    }

    public static function updateProfile(int $id, string $name, string $phone, ?string $org): void
    {
        Database::exec('UPDATE users SET name=?, phone=?, organization=? WHERE id=?', [$name, $phone ?: null, $org ?: null, $id]);
    }

    public static function adminUpdate(int $id, array $d): void
    {
        Database::exec('UPDATE users SET name=?, email=?, role=?, phone=?, organization=?, status=? WHERE id=?',
            [$d['name'], $d['email'], $d['role'], $d['phone'] ?: null, $d['organization'] ?: null, $d['status'], $id]);
        if (!empty($d['password']))
            Database::exec('UPDATE users SET password_hash=? WHERE id=?', [password_hash($d['password'], PASSWORD_DEFAULT), $id]);
    }

    public static function setPassword(int $id, string $pw): void
    {
        Database::exec('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
    }

    // ---- login throttling ----
    public static function isLocked(array $u): bool { return $u['locked_until'] && strtotime($u['locked_until']) > time(); }

    public static function recordFailure(array $u): void
    {
        $n = $u['failed_attempts'] + 1;
        if ($n >= config('security.max_failed_logins')) {
            Database::exec('UPDATE users SET failed_attempts=0, locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id=?',
                [config('security.lockout_minutes'), $u['id']]);
            Audit::log('auth.locked', 'user', $u['id'], 'Too many failed logins', $u['id']);
        } else {
            Database::exec('UPDATE users SET failed_attempts=? WHERE id=?', [$n, $u['id']]);
        }
    }
    public static function recordSuccess(int $id): void
    {
        Database::exec('UPDATE users SET failed_attempts=0, locked_until=NULL, last_login_at=NOW() WHERE id=?', [$id]);
    }
    public static function unlock(int $id): void { Database::exec('UPDATE users SET failed_attempts=0, locked_until=NULL WHERE id=?', [$id]); }

    public static function search(array $f, int $page, int $per = 15): array
    {
        $w = ['1=1']; $p = [];
        if (!empty($f['q'])) { $w[] = '(name LIKE ? OR email LIKE ?)'; $p[] = "%{$f['q']}%"; $p[] = "%{$f['q']}%"; }
        if (!empty($f['role']) && in_array($f['role'], ['admin', 'organizer', 'participant'], true)) { $w[] = 'role=?'; $p[] = $f['role']; }
        if (!empty($f['status']) && in_array($f['status'], ['active', 'inactive'], true)) { $w[] = 'status=?'; $p[] = $f['status']; }
        $where = implode(' AND ', $w);
        $total = (int)Database::value("SELECT COUNT(*) FROM users WHERE $where", $p);
        $off = ($page - 1) * $per;
        $rows = Database::all("SELECT * FROM users WHERE $where ORDER BY created_at DESC, id DESC LIMIT $per OFFSET $off", $p);
        return ['rows' => $rows, 'total' => $total, 'pages' => max(1, (int)ceil($total / $per))];
    }

    public static function organizers(): array
    {
        return Database::all("SELECT id, name, organization FROM users WHERE role IN ('organizer','admin') AND status='active' ORDER BY name");
    }
}
