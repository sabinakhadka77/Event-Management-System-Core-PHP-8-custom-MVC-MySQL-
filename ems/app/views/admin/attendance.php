<h1>Attendance monitor</h1><p class="muted">Events that have started. Mark attendance from each event's participant page.</p>
<div class="card table-wrap"><table><thead><tr><th>Event</th><th>Started</th><th>Registered</th><th>Present</th><th>Absent</th><th>Unmarked</th><th>Rate</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="7" class="muted">No events have started yet.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): $rate = $r['registered'] ? round($r['present'] / $r['registered'] * 100) : 0; ?>
<tr><td><a href="<?= url('manage/events/' . $r['id'] . '/participants') ?>"><?= e($r['title']) ?></a> <?= status_badge($r['effective_status']) ?></td><td><?= fmt_dt($r['start_datetime'], 'd M Y') ?></td>
<td><?= (int)$r['registered'] ?></td><td><?= (int)$r['present'] ?></td><td><?= (int)$r['absent'] ?></td><td><?= (int)$r['pending'] ?></td>
<td style="min-width:130px"><div class="cap-bar"><span style="width:<?= $rate ?>%"></span></div><small><?= $rate ?>%</small></td></tr><?php endforeach; ?></tbody></table></div>
