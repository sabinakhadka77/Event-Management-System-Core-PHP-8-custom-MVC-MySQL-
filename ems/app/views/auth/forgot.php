<div class="auth-card"><h1>Forgot password</h1>
  <p class="muted">Enter your account email and we'll send a reset link (valid for 60 minutes).</p>
  <form method="post" action="<?= url('forgot') ?>"><?= csrf_field() ?>
    <label>Email<input type="email" name="email" required autofocus></label>
    <button class="btn btn-block">Send reset link</button></form>
  <p class="muted"><a href="<?= url('login') ?>">Back to log in</a></p></div>
