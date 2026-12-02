<div class="auth-card">
  <h1>Create account</h1>
  <form method="post" action="<?= url('register') ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <label>Full name<input name="name" value="<?= e(old('name')) ?>" required maxlength="100"><?= error_for('name') ?></label>
    <label>Email<input type="email" name="email" value="<?= e(old('email')) ?>" required><?= error_for('email') ?></label>
    <label>Phone (optional)<input name="phone" value="<?= e(old('phone')) ?>"><?= error_for('phone') ?></label>
    <label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password" data-strength><?= error_for('password') ?>
      <small class="hint">8+ characters with upper-case, lower-case and a number. <span id="pw-meter"></span></small></label>
    <label>Confirm password<input type="password" name="password_confirm" required autocomplete="new-password"><?= error_for('password_confirm') ?></label>
    <button class="btn btn-block">Sign up</button>
  </form>
  <p class="muted">Already have an account? <a href="<?= url('login') ?>">Log in</a></p>
</div>
