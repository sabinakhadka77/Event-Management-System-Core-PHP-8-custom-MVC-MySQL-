<?php
class Auth
{
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function check(): bool { return isset($_SESSION['user']); }
    public static function id(): ?int { return $_SESSION['user']['id'] ?? null; }
    public static function role(): ?string { return $_SESSION['user']['role'] ?? null; }
    public static function is(string ...$roles): bool { return self::check() && in_array(self::role(), $roles, true); }

    public static function login(array $u): void
    {
        session_regenerate_id(true);                       // prevent session fixation
        $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
        $_SESSION['_last'] = time();
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Auto-logout on inactivity; also re-validates the account is still active. */
    public static function enforceSession(): void
    {
        if (!self::check()) return;
        $idle = config('security.idle_timeout');
        if (time() - ($_SESSION['_last'] ?? 0) > $idle) {
            self::logout();
            session_start();
            flash('warning', 'Your session expired due to inactivity. Please log in again.');
            return;
        }
        $_SESSION['_last'] = time();
        $st = Database::value('SELECT status FROM users WHERE id = ?', [self::id()]);
        if ($st !== 'active') {
            self::logout();
            session_start();
            flash('error', 'Your account is no longer active.');
        }
    }

    public static function homePath(): string
    {
        return match (self::role()) {
            'admin' => 'admin/dashboard',
            'organizer' => 'manage/dashboard',
            'participant' => 'my/registrations',
            default => '',
        };
    }

    public static function validPassword(string $p): ?string
    {
        $min = config('security.min_password_length');
        if (strlen($p) < $min) return "Password must be at least $min characters.";
        if (!preg_match('/[A-Z]/', $p) || !preg_match('/[a-z]/', $p) || !preg_match('/\d/', $p))
            return 'Password must contain upper-case, lower-case and a number.';
        return null;
    }
}
