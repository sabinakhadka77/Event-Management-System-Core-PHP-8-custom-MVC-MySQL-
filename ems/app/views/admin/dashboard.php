<?php
$h = (int)date('G'); $greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
$fill = $seats['cap'] ? round($seats['used'] / $seats['cap'] * 100) : 0;
$attTotal = ($att['present'] ?? 0) + ($att['absent'] ?? 0);
$attRate = $attTotal ? round(($att['present'] ?? 0) / $attTotal * 100) : 0;
$week = array_sum(array_slice($dailyVals, -7));
?>
<section class="dash-hero">
  <div>
    <small><?= date('l, d F Y') ?></small>
    <h1><?= $greet ?>, <?= e(explode(' ', Auth::user()['name'])[0]) ?> 👋</h1>
    <p><b><?= $week ?></b> new registration<?= $week === 1 ? '' : 's' ?> this week · <b><?= $fill ?>%</b> of upcoming seats are taken.</p>
  </div>
  <div class="hero-actions">
    <a class="btn btn-accent" href="<?= url('manage/events/create') ?>">＋ New event</a>
    <a class="btn btn-light" href="<?= url('admin/users/create') ?>">＋ Add user</a>
    <a class="btn btn-light" href="<?= url('admin/reports') ?>">📊 Reports</a>
  </div>
</section>

<div class="kpis">
  <a class="kpi k-indigo" href="<?= url('admin/users') ?>"><span class="ico">👥</span><b data-count="<?= $users['total'] ?>"><?= $users['total'] ?></b><span>Users</span><small><?= $users['organizers'] ?> organizers · <?= $users['participants'] ?> participants</small></a>
  <a class="kpi k-green" href="<?= url('manage/events') ?>"><span class="ico">🎪</span><b data-count="<?= $stats['total'] ?>"><?= $stats['total'] ?></b><span>Events</span><small><?= $stats['upcoming'] ?> upcoming · <?= $stats['drafts'] ?> drafts</small></a>
  <a class="kpi k-orange" href="<?= url('admin/registrations') ?>"><span class="ico">🎟️</span><b data-count="<?= $stats['active'] ?>"><?= $stats['active'] ?></b><span>Active registrations</span><small><?= $stats['cancelled'] ?> cancelled</small></a>
  <a class="kpi k-pink" href="<?= url('admin/attendance') ?>"><span class="ico">✅</span><b><?= $attRate ?>%</b><span>Attendance rate</span><small><?= (int)$stats['present'] ?> attended · <?= (int)$stats['absent'] ?> no-show</small></a>
</div>

<div class="dash-grid">
  <section class="card span-2"><div class="page-head"><h2>Registrations · last 14 days</h2><span class="chip"><?= array_sum($dailyVals) ?> total</span></div>
    <?= Chart::area($dailyLabels, $dailyVals) ?></section>
  <section class="card"><h2>Seat utilisation</h2>
    <?= Chart::donut([['Taken', $seats['used'], '#4f46e5'], ['Free', max(0, $seats['cap'] - $seats['used']), '#e4e7ee']], $fill . '%', 'of upcoming seats') ?></section>

  <section class="card"><h2>Registration status</h2>
    <?= Chart::donut([['Confirmed', $mix['registered'] ?? 0, '#16a34a'], ['Waiting list', $mix['waitlisted'] ?? 0, '#f59e0b'], ['Cancelled', $mix['cancelled'] ?? 0, '#dc2626']], (string)array_sum($mix), 'registrations') ?></section>
  <section class="card"><h2>Attendance</h2>
    <?= Chart::donut([['Present', $att['present'] ?? 0, '#16a34a'], ['Absent', $att['absent'] ?? 0, '#dc2626'], ['Pending', $att['pending'] ?? 0, '#cbd5e1']], (string)array_sum($att), 'confirmed seats') ?></section>
  <section class="card"><h2>Needs attention</h2>
    <ul class="attn">
      <li class="<?= $attention['waitlisted'] ? 'on' : '' ?>"><span>⏳</span> <b><?= $attention['waitlisted'] ?></b> on waiting lists</li>
      <li class="<?= $attention['drafts'] ? 'on' : '' ?>"><span>📝</span> <b><?= $attention['drafts'] ?></b> draft events unpublished</li>
      <li class="<?= $attention['locked'] ? 'on bad' : '' ?>"><span>🔒</span> <b><?= $attention['locked'] ?></b> locked accounts</li>
      <li class="<?= $attention['denied'] ? 'on bad' : '' ?>"><span>🛡️</span> <b><?= $attention['denied'] ?></b> failed logins / denied access (24h)</li>
    </ul></section>

  <section class="card span-2"><div class="page-head"><h2>Coming up</h2><a href="<?= url('manage/events') ?>">All events →</a></div>
    <?php if (!$soon): ?><p class="muted">No upcoming published events.</p><?php endif; ?>
    <?php foreach ($soon as $e): ?>
      <a class="up-row" href="<?= url('manage/events/' . $e['id'] . '/participants') ?>">
        <span class="datechip"><b><?= date('d', strtotime($e['start_datetime'])) ?></b><small><?= date('M', strtotime($e['start_datetime'])) ?></small></span>
        <span class="up-main"><strong><?= e($e['title']) ?></strong><small class="muted">📍 <?= e($e['venue']) ?> · <?= e($e['category_name']) ?></small></span>
        <span class="up-cap"><?= capacity_bar((int)$e['registered_count'], (int)$e['capacity']) ?></span>
      </a>
    <?php endforeach; ?></section>
  <section class="card"><h2>By category</h2>
    <?php $max = max([1] + array_map('intval', array_column($byCat, 'regs'))); foreach ($byCat as $c): ?>
      <div class="bar-row"><span><?= e($c['name']) ?></span><div class="bar"><i style="width:<?= round($c['regs'] / $max * 100) ?>%"></i></div><b><?= $c['regs'] ?></b></div><?php endforeach; ?></section>

  <section class="card span-3"><div class="page-head"><h2>Recent activity</h2><a href="<?= url('admin/audit') ?>">View audit log →</a></div>
    <ul class="feed"><?php foreach ($recent as $a):
      $ico = str_starts_with($a['action'], 'auth') ? '🔑' : (str_starts_with($a['action'], 'event') ? '🎪' : (str_starts_with($a['action'], 'registration') ? '🎟️' : (str_starts_with($a['action'], 'access') ? '🛡️' : '•'))); ?>
      <li><span class="fi"><?= $ico ?></span><span><code><?= e($a['action']) ?></code> by <b><?= e($a['user_name'] ?? 'guest') ?></b></span><small class="muted"><?= fmt_dt($a['created_at'], 'd M, h:i A') ?></small></li>
    <?php endforeach; ?></ul></section>
</div>
