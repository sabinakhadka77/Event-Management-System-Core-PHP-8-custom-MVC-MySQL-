<h1>My profile</h1>
<div class="card narrow">
  <form method="post" action="<?= url('profile') ?>"><?= csrf_field() ?>
    <label>Full name<input name="name" value="<?= e(old('name', $u['name'])) ?>" required maxlength="100"><?= error_for('name') ?></label>
    <label>Email<input value="<?= e($u['email']) ?>" disabled><small class="hint">Email changes are handled by an administrator.</small></label>
    <label>Phone<input name="phone" value="<?= e(old('phone', $u['phone'])) ?>"><?= error_for('phone') ?></label>
    <?php if ($u['role'] === 'organizer'): ?><label>Organization<input name="organization" value="<?= e(old('organization', $u['organization'])) ?>" maxlength="150"></label><?php endif; ?>
    <p class="muted">Role: <?= status_badge($u['role']) ?> · Member since <?= fmt_d($u['created_at']) ?> · Last login <?= fmt_dt($u['last_login_at']) ?></p>
    <button class="btn">Save changes</button> <a class="btn btn-ghost" href="<?= url('profile/password') ?>">Change password</a>
  </form>
</div>
