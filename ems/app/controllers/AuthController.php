<?php
class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::check()) redirect(Auth::homePath());
        $this->view('auth/login', ['title' => 'Log in']);
    }

    public function login(): void
    {
        $email = strtolower($this->post('email'));
        $pass = (string)($_POST['password'] ?? '');
        $generic = 'Invalid email or password.';
        $u = $email ? User::findByEmail($email) : null;

        if ($u && User::isLocked($u)) {
            $mins = max(1, (int)ceil((strtotime($u['locked_until']) - time()) / 60));
            Audit::log('auth.login_blocked', 'user', $u['id'], 'Locked account attempted login', $u['id']);
            $this->failWith(['email' => $email], ['form' => "Account temporarily locked. Try again in $mins minute(s)."], 'login');
        }
        if (!$u || !password_verify($pass, $u['password_hash'])) {
            if ($u) User::recordFailure($u);
            Audit::log('auth.login_failed', 'user', $u['id'] ?? null, 'Email: ' . mb_substr($email, 0, 100), $u['id'] ?? null);
            $this->failWith(['email' => $email], ['form' => $generic], 'login');
        }
        if ($u['status'] !== 'active') {
            Audit::log('auth.login_inactive', 'user', $u['id'], null, $u['id']);
            $this->failWith(['email' => $email], ['form' => 'This account has been deactivated. Contact an administrator.'], 'login');
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) User::setPassword($u['id'], $pass);
        User::recordSuccess($u['id']);
        $intended = $_SESSION['_intended'] ?? null;
        Auth::login($u);
        Audit::log('auth.login', 'user', $u['id']);
        flash('success', 'Welcome back, ' . $u['name'] . '!');
        if ($intended && str_starts_with($intended, '/') && !str_starts_with($intended, '//')) redirect($intended);
        redirect(Auth::homePath());
    }

    public function registerForm(): void
    {
        if (Auth::check()) redirect(Auth::homePath());
        $this->view('auth/register', ['title' => 'Create account']);
    }

    public function register(): void
    {
        $v = new Validator();
        $name = $v->required($_POST, 'name', 'Name', 100);
        $email = $v->email($_POST);
        $phone = $v->phone($_POST);
        $pw = (string)($_POST['password'] ?? '');
        if ($err = Auth::validPassword($pw)) $v->errors['password'] = $err;
        elseif ($pw !== (string)($_POST['password_confirm'] ?? '')) $v->errors['password_confirm'] = 'Passwords do not match.';
        if (!isset($v->errors['email']) && User::emailTaken($email)) $v->errors['email'] = 'This email is already registered.';
        if ($v->fails()) $this->failWith(['name' => $name, 'email' => $email, 'phone' => $phone], $v->errors, 'register');

        // Public sign-up always creates a participant; organizers/admins are created by an admin.
        $id = User::create(['name' => $name, 'email' => $email, 'password' => $pw, 'role' => 'participant', 'phone' => $phone]);
        Audit::log('user.registered', 'user', $id, $email, $id);
        $u = User::find($id);
        Auth::login($u);
        flash('success', 'Account created. Welcome!');
        redirect(Auth::homePath());
    }

    public function logout(): void
    {
        Audit::log('auth.logout', 'user', Auth::id());
        Auth::logout();
        session_start();
        flash('info', 'You have been logged out.');
        redirect('');
    }

    public function dashboard(): void { redirect(Auth::homePath()); }
}
