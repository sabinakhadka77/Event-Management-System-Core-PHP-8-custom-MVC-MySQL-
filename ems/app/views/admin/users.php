<div class="page-head"><h1>Users <small class="muted">(<?= (int)$total ?>)</small></h1><a class="btn" href="<?= url('admin/users/create') ?>">+ New user</a></div>
<form class="filters card" method="get"><input type="search" name="q" placeholder="Name or email" value="<?= e($f['q']) ?>">
  <select name="role"><option value="">All roles</option><?php foreach (['admin', 'organizer', 'participant'] as $r): ?><option value="<?= $r ?>"<?= selected($f['role'], $r) ?>><?= ucfirst($r) ?></option><?php endforeach; ?></select>
  <select name="status"><option value="">Any status</option><option value="active"<?= selected($f['status'], 'active') ?>>Active</option><option value="inactive"<?= selected($f['status'], 'inactive') ?>>Inactive</option></select>
  <button class="btn">Filter</button></form>
<div class="card table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last login</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($users as $u): $locked = User::isLocked($u); ?>
<tr><td><strong><?= e($u['name']) ?></strong><?php if ($u['organization']): ?><br><small class="muted"><?= e($u['organization']) ?></small><?php endif; ?></td>
  <td><?= e($u['email']) ?></td><td><?= status_badge($u['role']) ?></td>
  <td><?= status_badge($u['status']) ?><?= $locked ? ' ' . badge('locked', 'red') : '' ?></td><td><?= fmt_dt($u['last_login_at'], 'd M Y, h:i A') ?></td>
  <td class="actions"><a class="btn btn-sm btn-ghost" href="<?= url('admin/users/' . $u['id'] . '/edit') ?>">Edit</a>
    <?php if ($locked): ?><form method="post" action="<?= url('admin/users/' . $u['id'] . '/unlock') ?>"><?= csrf_field() ?><button class="btn btn-sm">Unlock</button></form><?php endif; ?>
    <?php if ((int)$u['id'] !== Auth::id()): ?><form method="post" action="<?= url('admin/users/' . $u['id'] . '/toggle') ?>" data-confirm="<?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?> this user?"><?= csrf_field() ?>
      <button class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-danger' : '' ?>"><?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?= paginate_links($page, $pages, array_filter($f)) ?>
