<h1>My registrations</h1>
<?php if (!$regs): ?><div class="card empty">You haven't registered for any events yet. <a href="<?= url('events') ?>">Browse events</a></div><?php else: ?>
<div class="card table-wrap"><table>
<thead><tr><th>Event</th><th>When</th><th>Registration</th><th>Attendance</th><th>Ticket</th><th></th></tr></thead><tbody>
<?php foreach ($regs as $r): [$can, $why] = Registration::cancellable($r); $hist = Registration::history((int)$r['id']); ?>
<tr>
  <td><a href="<?= url('events/' . $r['event_id']) ?>"><strong><?= e($r['title']) ?></strong></a><br><small class="muted"><?= e($r['venue']) ?></small></td>
  <td><?= fmt_dt($r['start_datetime']) ?></td>
  <td><?= status_badge($r['status']) ?><?php if ($r['event_status'] === 'cancelled'): ?> <?= status_badge('cancelled') ?> event<?php endif; ?>
    <details class="hist"><summary>History</summary><ul><?php foreach ($hist as $h): ?><li><?= e($h['action']) ?> · <?= fmt_dt($h['created_at'], 'd M, h:i A') ?></li><?php endforeach; ?></ul></details></td>
  <td><?= $r['status'] === 'registered' ? status_badge($r['attendance_status']) : '—' ?></td>
  <td><?php if ($r['status'] === 'registered'): ?><a href="<?= url('my/registrations/' . $r['id'] . '/ticket') ?>" target="_blank"><code><?= e($r['ticket_code']) ?></code></a><?php else: ?>—<?php endif; ?></td>
  <td><?php if ($can): ?>
      <form method="post" action="<?= url('my/registrations/' . $r['id'] . '/cancel') ?>" data-confirm="Cancel this registration?"><?= csrf_field() ?><button class="btn btn-sm btn-danger">Cancel</button></form>
    <?php elseif ($r['status'] !== 'cancelled'): ?><small class="muted"><?= e($why) ?></small><?php endif; ?></td>
</tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<p class="muted">You can cancel until <?= (int)config('registration.cancel_cutoff_hours') ?> hours before an event starts.</p>
