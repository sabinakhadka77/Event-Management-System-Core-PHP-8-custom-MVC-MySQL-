<div class="auth-card">
  <h1>Log in</h1>
  <?php if ($m = error_for('form')): ?><div class="alert alert-error"><?= strip_tags($m) ?></div><?php endif; ?>
  <form method="post" action="<?= url('login') ?>" novalidate>
    <?= csrf_field() ?>
    <label>Email<input type="email" name="email" value="<?= e(old('email')) ?>" required autofocus autocomplete="username"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-block">Log in</button>
  </form>
  <p class="muted"><a href="<?= url('forgot') ?>">Forgot your password?</a></p>
  <p class="muted">New here? <a href="<?= url('register') ?>">Create a participant account</a></p>
</div>
