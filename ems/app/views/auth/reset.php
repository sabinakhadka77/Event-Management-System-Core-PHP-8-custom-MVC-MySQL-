<div class="auth-card"><h1>Set a new password</h1>
  <form method="post" action="<?= url('reset') ?>"><?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <label>New password<input type="password" name="password" required minlength="8" autocomplete="new-password" data-strength><?= error_for('password') ?><small class="hint"><span id="pw-meter"></span></small></label>
    <label>Confirm password<input type="password" name="password_confirm" required autocomplete="new-password"><?= error_for('password_confirm') ?></label>
    <button class="btn btn-block">Update password</button></form></div>
