<?php
class AdminController extends Controller
{
    public function dashboard(): void
    {
        $users = Database::one("SELECT COUNT(*) total, SUM(role='admin') admins, SUM(role='organizer') organizers,
            SUM(role='participant') participants, SUM(status='inactive') inactive FROM users");
        $top = Database::all("SELECT e.id, e.title, e.capacity, " . Event::COUNT . " AS registered_count FROM events e
            WHERE e.event_status<>'cancelled' ORDER BY registered_count DESC LIMIT 5");
        $byCat = Database::all("SELECT c.name, COUNT(r.id) AS regs FROM categories c LEFT JOIN events e ON e.category_id=c.id
            LEFT JOIN registrations r ON r.event_id=e.id AND r.status='registered' GROUP BY c.id ORDER BY regs DESC");
        $monthly = Database::all("SELECT DATE_FORMAT(registered_at,'%Y-%m') m, COUNT(*) c FROM registrations
            WHERE registered_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY m ORDER BY m");
        $recent = Database::all("SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 8");
        [$dl, $dv] = Chart::dailySeries(Database::all("SELECT DATE(registered_at) d, COUNT(*) c FROM registrations
            WHERE registered_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY d"), 14);
        $mix = array_map('intval', Database::one("SELECT SUM(status='registered') registered, SUM(status='waitlisted') waitlisted, SUM(status='cancelled') cancelled FROM registrations") ?: []);
        $att = array_map('intval', Database::one("SELECT SUM(attendance_status='present') present, SUM(attendance_status='absent') absent, SUM(attendance_status='pending') pending FROM registrations WHERE status='registered'") ?: []);
        $soon = Database::all(Event::SELECT . " WHERE e.publication_status='published' AND e.event_status='scheduled' AND e.end_datetime >= NOW() ORDER BY e.start_datetime LIMIT 5");
        $seats = Database::one("SELECT COALESCE(SUM(capacity),0) cap, COALESCE(SUM(" . Event::COUNT . "),0) used FROM events e WHERE e.event_status='scheduled' AND e.end_datetime >= NOW()");
        $attention = [
            'waitlisted' => (int)($mix['waitlisted'] ?? 0),
            'drafts' => (int)Database::value("SELECT COUNT(*) FROM events WHERE publication_status='draft' AND event_status='scheduled'"),
            'locked' => (int)Database::value("SELECT COUNT(*) FROM users WHERE locked_until > NOW()"),
            'denied' => (int)Database::value("SELECT COUNT(*) FROM audit_logs WHERE action IN ('access.denied','auth.login_failed') AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)"),
        ];
        $this->view('admin/dashboard', ['title' => 'Admin dashboard', 'users' => array_map('intval', $users), 'stats' => Event::stats(),
            'top' => $top, 'byCat' => $byCat, 'monthly' => $monthly, 'recent' => $recent, 'dailyLabels' => $dl, 'dailyVals' => $dv,
            'mix' => $mix, 'att' => $att, 'soon' => $soon, 'seats' => array_map('intval', $seats), 'attention' => $attention]);
    }

    // ---------------- Users ----------------
    public function users(): void
    {
        $f = ['q' => $this->input('q'), 'role' => $this->input('role'), 'status' => $this->input('status')];
        $page = max(1, (int)$this->input('page', 1));
        $res = User::search($f, $page);
        $this->view('admin/users', ['title' => 'Users', 'users' => $res['rows'], 'pages' => $res['pages'], 'total' => $res['total'], 'page' => $page, 'f' => $f]);
    }

    public function userCreate(): void { $this->view('admin/user_form', ['title' => 'Create user', 'u' => null]); }

    private function validateUser(?array $existing): array
    {
        $v = new Validator();
        $d = ['name' => $v->required($_POST, 'name', 'Name', 100), 'email' => $v->email($_POST), 'phone' => $v->phone($_POST),
              'organization' => mb_substr($this->post('organization'), 0, 150),
              'role' => $this->post('role'), 'status' => $this->post('status', 'active'), 'password' => (string)($_POST['password'] ?? '')];
        if (!in_array($d['role'], ['admin', 'organizer', 'participant'], true)) $v->errors['role'] = 'Invalid role.';
        if (!in_array($d['status'], ['active', 'inactive'], true)) $v->errors['status'] = 'Invalid status.';
        if (!isset($v->errors['email']) && User::emailTaken($d['email'], $existing['id'] ?? 0)) $v->errors['email'] = 'This email is already in use.';
        if (!$existing || $d['password'] !== '') { if ($e = Auth::validPassword($d['password'])) $v->errors['password'] = $e; }
        if ($existing && (int)$existing['id'] === Auth::id() && ($d['role'] !== 'admin' || $d['status'] !== 'active'))
            $v->errors['role'] = 'You cannot demote or deactivate your own account.';
        return [$d, $v->errors];
    }

    public function userStore(): void
    {
        [$d, $err] = $this->validateUser(null);
        if ($err) { unset($_POST['password']); $this->failWith($_POST, $err, 'admin/users/create'); }
        $id = User::create($d);
        Audit::log('user.created', 'user', $id, "{$d['email']} as {$d['role']}");
        flash('success', 'User created.');
        redirect('admin/users');
    }

    public function userEdit(int $id): void
    {
        $u = User::find($id) ?? $this->abort(404);
        $this->view('admin/user_form', ['title' => 'Edit user', 'u' => $u]);
    }

    public function userUpdate(int $id): void
    {
        $u = User::find($id) ?? $this->abort(404);
        [$d, $err] = $this->validateUser($u);
        if ($err) { unset($_POST['password']); $this->failWith($_POST, $err, "admin/users/$id/edit"); }
        User::adminUpdate($id, $d);
        Audit::log('user.updated', 'user', $id, "{$d['email']} role={$d['role']} status={$d['status']}" . ($d['password'] ? ' (password reset)' : ''));
        flash('success', 'User updated.');
        redirect('admin/users');
    }

    public function userToggle(int $id): void
    {
        $u = User::find($id) ?? $this->abort(404);
        if ($id === Auth::id()) { flash('error', 'You cannot deactivate your own account.'); redirect('admin/users'); }
        $new = $u['status'] === 'active' ? 'inactive' : 'active';
        Database::exec('UPDATE users SET status=? WHERE id=?', [$new, $id]);
        Audit::log('user.' . ($new === 'active' ? 'activated' : 'deactivated'), 'user', $id, $u['email']);
        flash('success', "User is now $new.");
        $this->back('admin/users');
    }

    public function userUnlock(int $id): void
    {
        User::find($id) ?? $this->abort(404);
        User::unlock($id);
        Audit::log('user.unlocked', 'user', $id);
        flash('success', 'Account unlocked.');
        $this->back('admin/users');
    }

    // ---------------- Categories ----------------
    public function categories(): void { $this->view('admin/categories', ['title' => 'Categories', 'cats' => Category::all()]); }

    private function catData(int $except): array
    {
        $v = new Validator();
        $name = $v->required($_POST, 'name', 'Name', 80);
        $desc = mb_substr($this->post('description'), 0, 255);
        if (!$v->fails() && Category::nameTaken($name, $except)) $v->errors['name'] = 'A category with this name already exists.';
        return [$name, $desc, $v->errors];
    }

    public function categoryStore(): void
    {
        [$n, $d, $err] = $this->catData(0);
        if ($err) { flash('error', implode(' ', $err)); redirect('admin/categories'); }
        $id = Category::create($n, $d);
        Audit::log('category.created', 'category', $id, $n);
        flash('success', 'Category added.');
        redirect('admin/categories');
    }

    public function categoryUpdate(int $id): void
    {
        Category::find($id) ?? $this->abort(404);
        [$n, $d, $err] = $this->catData($id);
        if ($err) { flash('error', implode(' ', $err)); redirect('admin/categories'); }
        Category::update($id, $n, $d);
        Audit::log('category.updated', 'category', $id, $n);
        flash('success', 'Category updated.');
        redirect('admin/categories');
    }

    public function categoryDelete(int $id): void
    {
        $c = Category::find($id) ?? $this->abort(404);
        $cnt = (int)Database::value('SELECT COUNT(*) FROM events WHERE category_id=?', [$id]);
        if ($cnt) flash('error', "Cannot delete \"{$c['name']}\": $cnt event(s) use it.");
        else { Category::delete($id); Audit::log('category.deleted', 'category', $id, $c['name']); flash('success', 'Category deleted.'); }
        redirect('admin/categories');
    }

    // ---------------- Registrations & attendance ----------------
    private function regFilters(): array
    {
        return ['q' => $this->input('q'), 'event' => (int)$this->input('event') ?: '', 'status' => $this->input('status'), 'attendance' => $this->input('attendance')];
    }

    public function registrations(): void
    {
        $f = $this->regFilters(); $page = max(1, (int)$this->input('page', 1));
        $res = Registration::search($f, $page);
        $this->view('admin/registrations', ['title' => 'Registrations', 'rows' => $res['rows'], 'pages' => $res['pages'], 'total' => $res['total'],
            'page' => $page, 'f' => $f, 'events' => Database::all('SELECT id, title FROM events ORDER BY start_datetime DESC')]);
    }

    public function registrationCancel(int $id): void
    {
        try {
            Registration::cancel($id, Auth::id(), true);
            Audit::log('registration.cancelled_by_admin', 'registration', $id);
            flash('success', 'Registration cancelled.');
        } catch (RegistrationException $e) { flash('error', $e->getMessage()); }
        $this->back('admin/registrations');
    }

    public function attendance(): void
    {
        $rows = Database::all("SELECT e.id, e.title, e.start_datetime, e.capacity, " . Event::EFFECTIVE . " AS effective_status,
            SUM(r.status='registered') AS registered, SUM(r.status='registered' AND r.attendance_status='present') AS present,
            SUM(r.status='registered' AND r.attendance_status='absent') AS absent,
            SUM(r.status='registered' AND r.attendance_status='pending') AS pending
            FROM events e LEFT JOIN registrations r ON r.event_id=e.id WHERE e.publication_status='published' AND e.start_datetime <= NOW()
            GROUP BY e.id ORDER BY e.start_datetime DESC LIMIT 100");
        $this->view('admin/attendance', ['title' => 'Attendance monitor', 'rows' => $rows]);
    }

    // ---------------- Reports ----------------
    private function reportRows(string $from, string $to): array
    {
        $w = ['1=1']; $p = [];
        if ($from) { $w[] = 'e.start_datetime >= ?'; $p[] = "$from 00:00:00"; }
        if ($to) { $w[] = 'e.start_datetime <= ?'; $p[] = "$to 23:59:59"; }
        return Database::all("SELECT e.id, e.title, c.name AS category, u.name AS organizer, e.start_datetime, e.capacity, e.publication_status,
            " . Event::EFFECTIVE . " AS effective_status,
            COALESCE(SUM(r.status='registered'),0) AS registered, COALESCE(SUM(r.status='cancelled'),0) AS cancelled,
            COALESCE(SUM(r.status='registered' AND r.attendance_status='present'),0) AS present
            FROM events e JOIN categories c ON c.id=e.category_id JOIN users u ON u.id=e.organizer_id
            LEFT JOIN registrations r ON r.event_id=e.id WHERE " . implode(' AND ', $w) . " GROUP BY e.id ORDER BY e.start_datetime DESC", $p);
    }

    private function validDate(string $d): string { return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : ''; }

    public function reports(): void
    {
        $from = $this->validDate($this->input('from')); $to = $this->validDate($this->input('to'));
        $this->view('admin/reports', ['title' => 'Reports', 'rows' => $this->reportRows($from, $to), 'from' => $from, 'to' => $to]);
    }

    public function reportsExport(): void
    {
        $rows = $this->reportRows($this->validDate($this->input('from')), $this->validDate($this->input('to')));
        Audit::log('report.exported', 'report', null, 'Events summary');
        $this->csv('events-report.csv', ['ID', 'Title', 'Category', 'Organizer', 'Start', 'Status', 'Published', 'Capacity', 'Registered', 'Cancelled', 'Present', 'Fill %', 'Attendance %'],
            array_map(fn($r) => [$r['id'], $r['title'], $r['category'], $r['organizer'], $r['start_datetime'], $r['effective_status'], $r['publication_status'], $r['capacity'],
                $r['registered'], $r['cancelled'], $r['present'], round($r['registered'] / $r['capacity'] * 100, 1), $r['registered'] ? round($r['present'] / $r['registered'] * 100, 1) : 0], $rows));
    }

    // ---------------- Audit ----------------
    public function audit(): void
    {
        $f = ['action' => $this->input('action'), 'user' => $this->input('user'), 'from' => $this->validDate($this->input('from')), 'to' => $this->validDate($this->input('to'))];
        $page = max(1, (int)$this->input('page', 1));
        $res = Audit::search($f, $page);
        $this->view('admin/audit', ['title' => 'Audit logs', 'rows' => $res['rows'], 'pages' => $res['pages'], 'total' => $res['total'], 'page' => $page, 'f' => $f]);
    }
}
