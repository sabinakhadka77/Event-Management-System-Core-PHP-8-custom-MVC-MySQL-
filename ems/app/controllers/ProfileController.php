<?php
class ProfileController extends Controller
{
    public function edit(): void
    {
        $this->view('profile/edit', ['title' => 'My profile', 'u' => User::find(Auth::id())]);
    }

    public function update(): void
    {
        $v = new Validator();
        $name = $v->required($_POST, 'name', 'Name', 100);
        $phone = $v->phone($_POST);
        $org = mb_substr($this->post('organization'), 0, 150);
        if ($v->fails()) $this->failWith($_POST, $v->errors, 'profile');
        User::updateProfile(Auth::id(), $name, $phone, Auth::is('organizer') ? $org : null);
        $_SESSION['user']['name'] = $name;
        Audit::log('profile.updated', 'user', Auth::id());
        flash('success', 'Profile updated.');
        redirect('profile');
    }

    public function passwordForm(): void { $this->view('profile/password', ['title' => 'Change password']); }

    public function password(): void
    {
        $u = User::find(Auth::id());
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $err = [];
        if (!password_verify($cur, $u['password_hash'])) $err['current_password'] = 'Current password is incorrect.';
        if ($e = Auth::validPassword($new)) $err['new_password'] = $e;
        elseif ($new !== (string)($_POST['new_password_confirm'] ?? '')) $err['new_password_confirm'] = 'Passwords do not match.';
        elseif (password_verify($new, $u['password_hash'])) $err['new_password'] = 'New password must differ from the current one.';
        if ($err) $this->failWith([], $err, 'profile/password');
        User::setPassword($u['id'], $new);
        session_regenerate_id(true);
        Audit::log('auth.password_changed', 'user', $u['id']);
        flash('success', 'Password changed successfully.');
        redirect('profile');
    }
}
