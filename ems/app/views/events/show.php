<?php $full = $e['registered_count'] >= $e['capacity']; ?>
<p><a href="<?= url('events') ?>">← All events</a></p>
<div class="detail">
  <div class="detail-main card">
    <?php if ($e['image']): ?><img class="cover" src="<?= e(upload_url($e['image'])) ?>" alt=""><?php endif; ?>
    <p><?= status_badge($e['effective_status']) ?> <?php if ($e['publication_status'] === 'draft'): ?><?= status_badge('draft') ?><?php endif; ?> <span class="chip"><?= e($e['category_name']) ?></span></p>
    <h1><?= e($e['title']) ?></h1>
    <p class="muted">Organized by <strong><?= e($e['organizer_name']) ?></strong><?= $e['organizer_org'] ? ' · ' . e($e['organizer_org']) : '' ?></p>
    <div class="prose"><?= nl2br(e($e['description'])) ?></div>
    <p><a class="btn btn-sm btn-ghost" href="<?= url('events/' . $e['id'] . '/calendar') ?>">📅 Add to calendar</a></p>
    <?php if ($e['publication_status'] === 'published'): ?>
    <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
    <h2>Reviews <?php if ($fb['count']): ?><small class="muted">★ <?= $fb['avg'] ?> (<?= $fb['count'] ?>)</small><?php endif; ?></h2>
    <?php if ($canReview && !$myReview): ?>
      <form method="post" action="<?= url('events/' . $e['id'] . '/feedback') ?>"><?= csrf_field() ?>
        <label>Your rating <select name="rating" required><option value="">Select…</option><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= str_repeat('★', $i) ?></option><?php endfor; ?></select></label>
        <label>Comment (optional)<textarea name="comment" rows="3" maxlength="1000"></textarea></label>
        <button class="btn btn-sm">Submit review</button>
      </form>
    <?php endif; ?>
    <?php if (!$reviews): ?><p class="muted">No reviews yet. Attendees can review after the event ends.</p><?php endif; ?>
    <?php foreach ($reviews as $rv): ?><div class="row-item"><div><strong><?= e($rv['name']) ?></strong> <span style="color:var(--accent)"><?= str_repeat('★', (int)$rv['rating']) ?></span><br><span class="muted"><?= e($rv['comment']) ?></span></div><small class="muted"><?= fmt_d($rv['created_at']) ?></small></div><?php endforeach; ?>
    <?php endif; ?>
  </div>
  <aside class="detail-side card">
    <dl>
      <dt>Starts</dt><dd><?= fmt_dt($e['start_datetime']) ?></dd>
      <dt>Ends</dt><dd><?= fmt_dt($e['end_datetime']) ?></dd>
      <dt>Venue</dt><dd><?= e($e['venue']) ?></dd>
      <dt>Registration</dt><dd><?= fmt_dt($e['registration_opens_at'], 'd M Y h:i A') ?> → <?= fmt_dt($e['registration_closes_at'], 'd M Y h:i A') ?></dd>
      <dt>Seats</dt><dd><?= capacity_bar((int)$e['registered_count'], (int)$e['capacity']) ?></dd>
    </dl>
    <?php if (Auth::is('participant')): ?>
      <?php if ($reg && $reg['status'] === 'registered'): ?>
        <div class="alert alert-success">✔ You're registered.</div>
        <a class="btn btn-block" href="<?= url('my/registrations') ?>">View my ticket</a>
      <?php elseif ($reg && $reg['status'] === 'waitlisted'): ?>
        <div class="alert alert-info">You're on the waiting list.</div>
      <?php elseif ($blocker): ?>
        <div class="alert alert-warning"><?= e($blocker) ?></div>
      <?php else: ?>
        <form method="post" action="<?= url('events/' . $e['id'] . '/register') ?>"><?= csrf_field() ?>
          <button class="btn btn-block"><?= $full ? 'Join waiting list' : 'Register now' ?></button>
          <?php if ($full): ?><small class="hint">This event is full. You'll be promoted automatically if a seat opens.</small><?php endif; ?>
        </form>
        <?php if ($reg && $reg['status'] === 'cancelled'): ?><small class="hint">You previously cancelled – you can register again.</small><?php endif; ?>
      <?php endif; ?>
    <?php elseif (!Auth::check()): ?>
      <?php if ($blocker): ?><div class="alert alert-warning"><?= e($blocker) ?></div><?php endif; ?>
      <a class="btn btn-block" href="<?= url('login') ?>">Log in to register</a>
      <small class="hint">No account? <a href="<?= url('register') ?>">Sign up free</a></small>
    <?php else: ?>
      <div class="alert alert-info">Staff accounts can't register for events.</div>
      <a class="btn btn-block btn-ghost" href="<?= url('manage/events/' . $e['id'] . '/edit') ?>">Manage this event</a>
    <?php endif; ?>
  </aside>
</div>
