<?php
/** Forgot / reset password using single-use, hashed, expiring tokens. */
class PasswordController extends Controller
{
    public function forgotForm(): void { $this->view('auth/forgot', ['title' => 'Forgot password']); }

    public function forgot(): void
    {
        $email = strtolower($this->post('email'));
        $u = filter_var($email, FILTER_VALIDATE_EMAIL) ? User::findByEmail($email) : null;
        if ($u && $u['status'] === 'active') {
            $recent = (int)Database::value('SELECT COUNT(*) FROM password_resets WHERE user_id=? AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)', [$u['id']]);
            if ($recent < 3) {                                   // throttle
                $token = bin2hex(random_bytes(32));
                Database::exec('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL', [$u['id']]);
                Database::exec('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 60 MINUTE))', [$u['id'], hash('sha256', $token)]);
                $link = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . url('reset?token=' . $token);
                Mailer::send($u['email'], 'Reset your password', "Hi {$u['name']},\n\nUse this link within 60 minutes to set a new password:\n$link\n\nIgnore this email if you did not request it.");
                Audit::log('auth.reset_requested', 'user', $u['id'], null, $u['id']);
            }
        }
        // Same answer whether or not the account exists (prevents user enumeration).
        flash('success', 'If that email is registered, a reset link has been sent. (Local demo: see storage/mail.log)');
        redirect('login');
    }

    private function validToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        return Database::one('SELECT * FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at > NOW()', [hash('sha256', $token)]);
    }

    public function resetForm(): void
    {
        $token = $this->input('token');
        if (!$this->validToken($token)) { flash('error', 'This reset link is invalid or has expired.'); redirect('forgot'); }
        $this->view('auth/reset', ['title' => 'Reset password', 'token' => $token]);
    }

    public function reset(): void
    {
        $token = $this->post('token');
        $row = $this->validToken($token);
        if (!$row) { flash('error', 'This reset link is invalid or has expired.'); redirect('forgot'); }
        $pw = (string)($_POST['password'] ?? '');
        $err = [];
        if ($e = Auth::validPassword($pw)) $err['password'] = $e;
        elseif ($pw !== (string)($_POST['password_confirm'] ?? '')) $err['password_confirm'] = 'Passwords do not match.';
        if ($err) $this->failWith([], $err, 'reset?token=' . $token);
        User::setPassword((int)$row['user_id'], $pw);
        User::unlock((int)$row['user_id']);
        Database::exec('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL', [$row['user_id']]);
        Audit::log('auth.password_reset', 'user', (int)$row['user_id'], null, (int)$row['user_id']);
        flash('success', 'Password updated. You can now log in.');
        redirect('login');
    }
}
