<div class="page-head no-print"><div><p><a href="<?= url('manage/events') ?>">← Events</a></p><h1>Event report</h1></div>
  <div><button class="btn" onclick="window.print()">Print / PDF</button> <a class="btn btn-ghost" href="<?= url('manage/events/' . $e['id'] . '/export') ?>">Export CSV</a></div></div>
<div class="card">
  <h2><?= e($e['title']) ?></h2>
  <p class="muted"><?= fmt_dt($e['start_datetime']) ?> – <?= fmt_dt($e['end_datetime'], 'h:i A') ?> · <?= e($e['venue']) ?> · Organizer: <?= e($e['organizer_name']) ?> · Generated <?= date('d M Y, h:i A') ?></p>
  <?php $att = $summary['active'] ? round($summary['present'] / $summary['active'] * 100) : 0; ?>
  <div class="stats">
    <div class="stat"><b><?= $summary['active'] ?></b><span>Confirmed</span></div>
    <div class="stat"><b><?= round($summary['active'] / $e['capacity'] * 100) ?>%</b><span>Capacity filled</span></div>
    <div class="stat"><b><?= $summary['waitlisted'] ?></b><span>Waitlisted</span></div>
    <div class="stat"><b><?= $summary['cancelled'] ?></b><span>Cancelled</span></div>
    <div class="stat"><b><?= $summary['present'] ?></b><span>Present</span></div>
    <div class="stat"><b><?= $att ?>%</b><span>Attendance rate</span></div>
  </div>
  <h3>Registrations per day</h3>
  <?php $max = max([1] + array_column($timeline, 'c')); foreach ($timeline as $t): ?>
    <div class="bar-row"><span><?= fmt_d($t['d']) ?></span><div class="bar"><i style="width:<?= round($t['c'] / $max * 100) ?>%"></i></div><b><?= $t['c'] ?></b></div>
  <?php endforeach; if (!$timeline): ?><p class="muted">No registrations yet.</p><?php endif; ?>
  <h3>Participant list</h3>
  <table><thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Attendance</th><th>Registered</th></tr></thead><tbody>
  <?php foreach ($regs as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['status']) ?></td>
    <td><?= $r['status'] === 'registered' ? e($r['attendance_status']) : '—' ?></td><td><?= fmt_dt($r['registered_at'], 'd M Y, h:i A') ?></td></tr><?php endforeach; ?></tbody></table>
</div>
