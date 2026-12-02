<h1>Notifications</h1>
<div class="card">
<?php if (!$items): ?><p class="muted">You have no notifications.</p><?php endif; ?>
<ul class="notif">
<?php foreach ($items as $n): ?>
  <li class="<?= $n['read_at'] ? '' : 'unread' ?>"><span><?= e($n['message']) ?></span>
    <small><?= fmt_dt($n['created_at']) ?><?php if ($n['link']): ?> · <a href="<?= url($n['link']) ?>">View</a><?php endif; ?></small></li>
<?php endforeach; ?>
</ul></div>
