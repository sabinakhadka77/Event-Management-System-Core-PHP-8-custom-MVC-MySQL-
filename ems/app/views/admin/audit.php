<h1>Audit logs <small class="muted">(<?= (int)$total ?>)</small></h1>
<form class="filters card" method="get"><input name="action" placeholder="Action prefix (e.g. auth)" value="<?= e($f['action']) ?>"><input name="user" placeholder="User name/email" value="<?= e($f['user']) ?>">
  <label class="inl">From <input type="date" name="from" value="<?= e($f['from']) ?>"></label><label class="inl">To <input type="date" name="to" value="<?= e($f['to']) ?>"></label><button class="btn">Filter</button></form>
<div class="card table-wrap"><table><thead><tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $a): ?><tr><td><?= fmt_dt($a['created_at'], 'd M Y, h:i:s A') ?></td><td><?= e($a['user_name'] ?? '—') ?></td><td><code><?= e($a['action']) ?></code></td>
<td><?= e($a['entity_type']) ?><?= $a['entity_id'] ? ' #' . (int)$a['entity_id'] : '' ?></td><td><?= e($a['details']) ?></td><td><?= e($a['ip_address']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?= paginate_links($page, $pages, array_filter($f)) ?>
