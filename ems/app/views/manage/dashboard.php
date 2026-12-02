<?php
$h = (int)date('G'); $greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
$fill = $seats['cap'] ? round($seats['used'] / $seats['cap'] * 100) : 0;
$week = array_sum(array_slice($dailyVals, -7));
?>
<section class="dash-hero">
  <div><small><?= date('l, d F Y') ?></small>
    <h1><?= $greet ?>, <?= e(explode(' ', Auth::user()['name'])[0]) ?> 👋</h1>
    <p><b><?= $week ?></b> new registration<?= $week === 1 ? '' : 's' ?> this week · your upcoming events are <b><?= $fill ?>%</b> full.</p></div>
  <div class="hero-actions"><a class="btn btn-accent" href="<?= url('manage/events/create') ?>">＋ New event</a>
    <a class="btn btn-light" href="<?= url('manage/events') ?>">My events</a></div>
</section>
<div class="kpis">
  <div class="kpi k-indigo"><span class="ico">🎪</span><b><?= $stats['total'] ?></b><span>My events</span><small><?= $stats['published'] ?> published · <?= $stats['drafts'] ?> drafts</small></div>
  <div class="kpi k-green"><span class="ico">📅</span><b><?= $stats['upcoming'] ?></b><span>Upcoming</span><small><?= $stats['cancelled'] ?> cancelled</small></div>
  <div class="kpi k-orange"><span class="ico">🎟️</span><b><?= $stats['active'] ?></b><span>Active registrations</span><small><?= $mix['waitlisted'] ?> on waiting list</small></div>
  <div class="kpi k-pink"><span class="ico">✅</span><b><?= $stats['present'] ?></b><span>Attended</span><small><?= $stats['absent'] ?> no-show</small></div>
</div>
<div class="dash-grid">
  <section class="card span-2"><div class="page-head"><h2>Registrations · last 14 days</h2><span class="chip"><?= array_sum($dailyVals) ?> total</span></div>
    <?= Chart::area($dailyLabels, $dailyVals) ?></section>
  <section class="card"><h2>Registration status</h2>
    <?= Chart::donut([['Confirmed', $mix['registered'], '#16a34a'], ['Waiting list', $mix['waitlisted'], '#f59e0b'], ['Cancelled', $mix['cancelled'], '#dc2626']], (string)array_sum($mix), 'registrations') ?></section>
  <section class="card span-2"><div class="page-head"><h2>Coming up</h2><a href="<?= url('manage/events') ?>">All events →</a></div>
    <?php if (!$upcoming): ?><p class="muted">No upcoming events. <a href="<?= url('manage/events/create') ?>">Create one</a></p><?php endif; ?>
    <?php foreach ($upcoming as $e): ?>
      <a class="up-row" href="<?= url('manage/events/' . $e['id'] . '/participants') ?>">
        <span class="datechip"><b><?= date('d', strtotime($e['start_datetime'])) ?></b><small><?= date('M', strtotime($e['start_datetime'])) ?></small></span>
        <span class="up-main"><strong><?= e($e['title']) ?></strong><small class="muted"><?= status_badge($e['publication_status']) ?> 📍 <?= e($e['venue']) ?></small></span>
        <span class="up-cap"><?= capacity_bar((int)$e['registered_count'], (int)$e['capacity']) ?></span></a>
    <?php endforeach; ?></section>
  <section class="card"><h2>Latest sign-ups</h2>
    <?php if (!$recent): ?><p class="muted">No registrations yet.</p><?php endif; ?>
    <ul class="feed"><?php foreach ($recent as $r): ?>
      <li><span class="fi"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span><span><b><?= e($r['name']) ?></b><br><small class="muted"><?= e($r['title']) ?></small></span><?= status_badge($r['status']) ?></li>
    <?php endforeach; ?></ul></section>
</div>
