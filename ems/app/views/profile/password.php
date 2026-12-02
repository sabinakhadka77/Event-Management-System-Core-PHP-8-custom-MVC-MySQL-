<h1>Change password</h1>
<div class="card narrow">
  <form method="post" action="<?= url('profile/password') ?>"><?= csrf_field() ?>
    <label>Current password<input type="password" name="current_password" required autocomplete="current-password"><?= error_for('current_password') ?></label>
    <label>New password<input type="password" name="new_password" required minlength="8" autocomplete="new-password" data-strength><?= error_for('new_password') ?><small class="hint"><span id="pw-meter"></span></small></label>
    <label>Confirm new password<input type="password" name="new_password_confirm" required autocomplete="new-password"><?= error_for('new_password_confirm') ?></label>
    <button class="btn">Update password</button>
  </form>
</div>
