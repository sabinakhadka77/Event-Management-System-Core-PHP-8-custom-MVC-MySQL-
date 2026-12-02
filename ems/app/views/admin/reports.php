<div class="page-head no-print"><h1>Reports</h1><div><button class="btn btn-ghost" onclick="window.print()">Print</button>
  <a class="btn" href="<?= url('admin/reports/export?' . http_build_query(array_filter(['from' => $from, 'to' => $to]))) ?>">Export CSV</a></div></div>
<form class="filters card no-print" method="get"><label class="inl">From <input type="date" name="from" value="<?= e($from) ?>"></label><label class="inl">To <input type="date" name="to" value="<?= e($to) ?>"></label><button class="btn">Apply</button></form>
<?php $tr = array_sum(array_column($rows, 'registered')); $tc = array_sum(array_column($rows, 'capacity')); $tp = array_sum(array_column($rows, 'present')); ?>
<div class="stats"><div class="stat"><b><?= count($rows) ?></b><span>Events</span></div><div class="stat"><b><?= $tr ?></b><span>Registrations</span></div>
  <div class="stat"><b><?= $tc ? round($tr / $tc * 100) : 0 ?>%</b><span>Avg. fill rate</span></div><div class="stat"><b><?= $tr ? round($tp / $tr * 100) : 0 ?>%</b><span>Attendance rate</span></div></div>
<div class="card table-wrap"><table><thead><tr><th>Event</th><th>Category</th><th>Organizer</th><th>Date</th><th>Status</th><th>Reg.</th><th>Cap.</th><th>Cancelled</th><th>Present</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['category']) ?></td><td><?= e($r['organizer']) ?></td><td><?= fmt_d($r['start_datetime']) ?></td>
<td><?= status_badge($r['effective_status']) ?></td><td><?= (int)$r['registered'] ?></td><td><?= (int)$r['capacity'] ?></td><td><?= (int)$r['cancelled'] ?></td><td><?= (int)$r['present'] ?></td></tr><?php endforeach; ?></tbody></table></div>
