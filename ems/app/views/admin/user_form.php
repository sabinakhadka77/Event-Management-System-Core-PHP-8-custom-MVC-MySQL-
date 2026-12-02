<?php $edit = (bool)$u; $v = fn($k, $d = '') => old($k, $edit ? ($u[$k] ?? $d) : $d); ?>
<h1><?= $edit ? 'Edit user' : 'Create user' ?></h1>
<form class="card narrow" method="post" action="<?= url($edit ? 'admin/users/' . $u['id'] : 'admin/users') ?>" novalidate><?= csrf_field() ?>
  <label>Full name *<input name="name" required maxlength="100" value="<?= e($v('name')) ?>"><?= error_for('name') ?></label>
  <label>Email *<input type="email" name="email" required value="<?= e($v('email')) ?>"><?= error_for('email') ?></label>
  <label>Phone<input name="phone" value="<?= e($v('phone')) ?>"><?= error_for('phone') ?></label>
  <label>Organization<input name="organization" maxlength="150" value="<?= e($v('organization')) ?>"></label>
  <label>Role *<select name="role"><?php foreach (['participant', 'organizer', 'admin'] as $r): ?><option value="<?= $r ?>"<?= selected($v('role', 'organizer'), $r) ?>><?= ucfirst($r) ?></option><?php endforeach; ?></select><?= error_for('role') ?></label>
  <label>Status<select name="status"><?php foreach (['active', 'inactive'] as $s): ?><option value="<?= $s ?>"<?= selected($v('status', 'active'), $s) ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select><?= error_for('status') ?></label>
  <label><?= $edit ? 'Reset password (leave blank to keep)' : 'Password *' ?><input type="password" name="password" autocomplete="new-password" data-strength <?= $edit ? '' : 'required' ?>><?= error_for('password') ?><small class="hint"><span id="pw-meter"></span></small></label>
  <button class="btn">Save</button> <a class="btn btn-ghost" href="<?= url('admin/users') ?>">Cancel</a>
</form>
