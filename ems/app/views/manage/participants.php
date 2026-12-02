<div class="page-head"><div><p><a href="<?= url('manage/events') ?>">← Events</a></p><h1><?= e($e['title']) ?></h1>
  <p class="muted"><?= fmt_dt($e['start_datetime']) ?> · <?= e($e['venue']) ?> · <?= status_badge($e['effective_status']) ?></p></div>
  <div><a class="btn btn-ghost" href="<?= url('manage/events/' . $e['id'] . '/report') ?>">Report</a>
  <a class="btn btn-ghost" href="<?= url('manage/events/' . $e['id'] . '/export') ?>">Export CSV</a></div></div>
<div class="stats">
  <div class="stat"><b><?= $summary['active'] ?>/<?= (int)$e['capacity'] ?></b><span>Seats filled</span></div>
  <div class="stat"><b><?= $summary['waitlisted'] ?></b><span>Waitlisted</span></div>
  <div class="stat"><b><?= $summary['present'] ?></b><span>Present</span></div>
  <div class="stat"><b><?= $summary['absent'] ?></b><span>Absent</span></div>
  <div class="stat"><b><?= $summary['pending'] ?></b><span>Not marked</span></div>
  <div class="stat"><b><?= $summary['cancelled'] ?></b><span>Cancelled</span></div>
</div>
<?= capacity_bar((int)$summary['active'], (int)$e['capacity']) ?>
<?php if ($started && $e['effective_status'] !== 'cancelled'): ?>
<form class="card inline-form" method="post" action="<?= url('manage/events/' . $e['id'] . '/checkin') ?>"><?= csrf_field() ?>
  <strong>Quick check-in</strong> <input name="code" placeholder="Enter ticket code" maxlength="10" required autocomplete="off" style="text-transform:uppercase"> <button class="btn">Check in</button></form>
<?php elseif ($e['effective_status'] !== 'cancelled'): ?><div class="alert alert-info">Attendance and check-in open when the event starts (<?= fmt_dt($e['start_datetime']) ?>).</div><?php endif; ?>
<div class="tabs"><?php foreach (['registered' => 'Registered', 'waitlisted' => 'Waiting list', 'cancelled' => 'Cancelled', '' => 'All'] as $k => $l): ?>
  <a class="<?= $status === $k ? 'active' : '' ?>" href="?status=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div>
<form method="post" action="<?= url('manage/events/' . $e['id'] . '/attendance-bulk') ?>"><?= csrf_field() ?>
<div class="card table-wrap"><table>
<thead><tr><?php if ($started): ?><th><input type="checkbox" data-check-all></th><?php endif; ?><th>Participant</th><th>Contact</th><th>Registered</th><th>Status</th><th>Attendance</th><th>Ticket</th></tr></thead><tbody>
<?php if (!$regs): ?><tr><td colspan="7" class="muted">Nobody here yet.</td></tr><?php endif; ?>
<?php foreach ($regs as $r): ?>
<tr><?php if ($started): ?><td><?php if ($r['status'] === 'registered'): ?><input type="checkbox" name="reg[]" value="<?= $r['id'] ?>"><?php endif; ?></td><?php endif; ?>
  <td><strong><?= e($r['name']) ?></strong></td><td><?= e($r['email']) ?><br><small class="muted"><?= e($r['phone']) ?></small></td>
  <td><?= fmt_dt($r['registered_at'], 'd M, h:i A') ?></td><td><?= status_badge($r['status']) ?></td>
  <td><?= $r['status'] === 'registered' ? status_badge($r['attendance_status']) : '—' ?></td><td><code><?= e($r['ticket_code']) ?></code></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php if ($started && $regs): ?><div class="bulk">Mark selected as:
  <button class="btn btn-sm" name="state" value="present">Present</button>
  <button class="btn btn-sm btn-ghost" name="state" value="absent">Absent</button>
  <button class="btn btn-sm btn-ghost" name="state" value="pending">Reset</button></div><?php endif; ?>
</form>
