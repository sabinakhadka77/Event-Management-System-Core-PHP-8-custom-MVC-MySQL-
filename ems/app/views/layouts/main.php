<?php $u = Auth::user(); $unread = $u ? Notification::unread($u['id']) : 0; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Home') ?> · <?= e(config('app_name')) ?></title>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
<header class="topbar">
  <div class="container nav">
    <a class="brand" href="<?= url('') ?>">◆ <?= e(config('app_name')) ?></a>
    <button class="nav-toggle" aria-label="Menu" type="button">☰</button>
    <nav class="menu" id="menu">
      <a href="<?= url('events') ?>">Events</a>
      <?php if (Auth::is('admin')): ?>
        <a href="<?= url('admin/dashboard') ?>">Dashboard</a>
        <a href="<?= url('admin/users') ?>">Users</a>
        <a href="<?= url('manage/events') ?>">Manage events</a>
        <a href="<?= url('admin/categories') ?>">Categories</a>
        <a href="<?= url('admin/registrations') ?>">Registrations</a>
        <a href="<?= url('admin/attendance') ?>">Attendance</a>
        <a href="<?= url('admin/reports') ?>">Reports</a>
        <a href="<?= url('admin/audit') ?>">Audit</a>
      <?php elseif (Auth::is('organizer')): ?>
        <a href="<?= url('manage/dashboard') ?>">Dashboard</a>
        <a href="<?= url('manage/events') ?>">My events</a>
        <a href="<?= url('manage/events/create') ?>">+ New event</a>
      <?php elseif (Auth::is('participant')): ?>
        <a href="<?= url('my/registrations') ?>">My registrations</a>
      <?php endif; ?>
    </nav>
    <div class="user-area">
      <?php if ($u): ?>
        <a class="bell" href="<?= url('notifications') ?>" title="Notifications">🔔<?php if ($unread): ?><b><?= $unread ?></b><?php endif; ?></a>
        <details class="dropdown"><summary><?= e($u['name']) ?> <?= status_badge($u['role']) ?></summary>
          <div class="dd-menu">
            <a href="<?= url('profile') ?>">My profile</a>
            <a href="<?= url('profile/password') ?>">Change password</a>
            <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="linklike">Log out</button></form>
          </div></details>
      <?php else: ?>
        <a class="btn btn-ghost" href="<?= url('login') ?>">Log in</a>
        <a class="btn" href="<?= url('register') ?>">Sign up</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="container">
  <?php foreach (get_flash() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['msg']) ?><button class="alert-x" type="button" aria-label="Dismiss">×</button></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="footer"><div class="container">© <?= date('Y') ?> <?= e(config('app_name')) ?> · Event Management System</div></footer>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
