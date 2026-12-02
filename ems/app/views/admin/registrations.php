<h1>Registrations <small class="muted">(<?= (int)$total ?>)</small></h1>
<form class="filters card" method="get"><input type="search" name="q" placeholder="Participant or event" value="<?= e($f['q']) ?>">
  <select name="event"><option value="">All events</option><?php foreach ($events as $ev): ?><option value="<?= $ev['id'] ?>"<?= selected($f['event'], $ev['id']) ?>><?= e($ev['title']) ?></option><?php endforeach; ?></select>
  <select name="status"><option value="">Any status</option><?php foreach (['registered', 'waitlisted', 'cancelled'] as $s): ?><option value="<?= $s ?>"<?= selected($f['status'], $s) ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
  <select name="attendance"><option value="">Any attendance</option><?php foreach (['pending', 'present', 'absent'] as $s): ?><option value="<?= $s ?>"<?= selected($f['attendance'], $s) ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
  <button class="btn">Filter</button></form>
<div class="card table-wrap"><table><thead><tr><th>Participant</th><th>Event</th><th>Registered</th><th>Status</th><th>Attendance</th><th>Ticket</th><th></th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="7" class="muted">No registrations found.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['name']) ?></strong><br><small class="muted"><?= e($r['email']) ?></small></td>
  <td><a href="<?= url('manage/events/' . $r['event_id'] . '/participants') ?>"><?= e($r['title']) ?></a><br><small class="muted"><?= fmt_dt($r['start_datetime'], 'd M Y') ?></small></td>
  <td><?= fmt_dt($r['registered_at'], 'd M Y, h:i A') ?></td><td><?= status_badge($r['status']) ?></td>
  <td><?= $r['status'] === 'registered' ? status_badge($r['attendance_status']) : '—' ?></td><td><code><?= e($r['ticket_code']) ?></code></td>
  <td><?php if (in_array($r['status'], ['registered', 'waitlisted'], true)): ?><form method="post" action="<?= url('admin/registrations/' . $r['id'] . '/cancel') ?>" data-confirm="Cancel this registration?"><?= csrf_field() ?><button class="btn btn-sm btn-danger">Cancel</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?= paginate_links($page, $pages, array_filter($f)) ?>
