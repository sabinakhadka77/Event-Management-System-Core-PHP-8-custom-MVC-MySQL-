<div class="page-head"><h1><?= e($title) ?></h1><a class="btn" href="<?= url('manage/events/create') ?>">+ New event</a></div>
<form class="filters card" method="get">
  <input type="search" name="q" placeholder="Search…" value="<?= e($f['q']) ?>">
  <select name="category"><option value="">All categories</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"<?= selected($f['category'], $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <select name="publication"><option value="">Any publication</option><option value="draft"<?= selected($f['publication'], 'draft') ?>>Draft</option><option value="published"<?= selected($f['publication'], 'published') ?>>Published</option></select>
  <select name="status"><option value="">Any status</option><?php foreach (['scheduled', 'ongoing', 'completed', 'cancelled'] as $s): ?><option value="<?= $s ?>"<?= selected($f['status'], $s) ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
  <button class="btn">Filter</button>
</form>
<div class="card table-wrap"><table>
<thead><tr><th>Event</th><?php if (Auth::is('admin')): ?><th>Organizer</th><?php endif; ?><th>Date</th><th>Status</th><th>Capacity</th><th>Actions</th></tr></thead><tbody>
<?php if (!$events): ?><tr><td colspan="6" class="muted">No events found.</td></tr><?php endif; ?>
<?php foreach ($events as $e): $es = $e['effective_status']; ?>
<tr>
  <td><a href="<?= url('events/' . $e['id']) ?>"><strong><?= e($e['title']) ?></strong></a><br><small class="muted"><?= e($e['category_name']) ?></small></td>
  <?php if (Auth::is('admin')): ?><td><?= e($e['organizer_name']) ?></td><?php endif; ?>
  <td><?= fmt_dt($e['start_datetime'], 'd M Y, h:i A') ?></td>
  <td><?= status_badge($e['publication_status']) ?> <?= status_badge($es) ?></td>
  <td style="min-width:150px"><?= capacity_bar((int)$e['registered_count'], (int)$e['capacity']) ?></td>
  <td class="actions">
    <a class="btn btn-sm btn-ghost" href="<?= url('manage/events/' . $e['id'] . '/participants') ?>">Participants</a>
    <?php if (!in_array($es, ['cancelled', 'completed'], true)): ?><a class="btn btn-sm btn-ghost" href="<?= url('manage/events/' . $e['id'] . '/edit') ?>">Edit</a><?php endif; ?>
    <a class="btn btn-sm btn-ghost" href="<?= url('manage/events/' . $e['id'] . '/report') ?>">Report</a>
    <?php if ($es === 'scheduled'): ?>
      <?php if ($e['publication_status'] === 'draft'): ?>
        <form method="post" action="<?= url('manage/events/' . $e['id'] . '/publish') ?>"><?= csrf_field() ?><button class="btn btn-sm">Publish</button></form>
      <?php else: ?>
        <form method="post" action="<?= url('manage/events/' . $e['id'] . '/unpublish') ?>" data-confirm="Move this event back to draft?"><?= csrf_field() ?><button class="btn btn-sm btn-ghost">Unpublish</button></form>
      <?php endif; ?>
    <?php endif; ?>
    <?php if (in_array($es, ['scheduled', 'ongoing'], true)): ?>
      <form method="post" action="<?= url('manage/events/' . $e['id'] . '/cancel') ?>" data-confirm="Cancel this event? All registered participants will be notified. This cannot be undone."><?= csrf_field() ?><button class="btn btn-sm btn-danger">Cancel event</button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?></tbody></table></div>
<?= paginate_links($page, $pages, array_filter(['q' => $f['q'], 'category' => $f['category'], 'publication' => $f['publication'], 'status' => $f['status']])) ?>
