<?php
$edit = (bool)$e; $v = fn($k) => old($k, $edit ? ($e[$k] ?? '') : '');
$dt = fn($k) => old($k) !== '' ? old($k) : ($edit ? dt_local($e[$k]) : '');
$locked = $edit && in_array($e['effective_status'], ['cancelled', 'completed'], true);
?>
<div class="page-head"><h1><?= $edit ? 'Edit event' : 'Create event' ?></h1>
<?php if ($edit): ?><a class="btn btn-ghost" href="<?= url('manage/events/' . $e['id'] . '/participants') ?>">Participants (<?= (int)$e['registered_count'] ?>)</a><?php endif; ?></div>
<?php if ($locked): ?><div class="alert alert-warning">This event is <?= e($e['effective_status']) ?> and can no longer be edited.</div><?php endif; ?>
<form class="card form-grid" method="post" enctype="multipart/form-data" novalidate data-event-form
      action="<?= url($edit ? 'manage/events/' . $e['id'] : 'manage/events') ?>">
  <?= csrf_field() ?>
  <fieldset <?= $locked ? 'disabled' : '' ?>>
  <label class="span2">Title *<input name="title" maxlength="150" required value="<?= e($v('title')) ?>"><?= error_for('title') ?></label>
  <label>Category *<select name="category_id" required><option value="">Select…</option>
    <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"<?= selected($v('category_id'), $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?= error_for('category_id') ?></label>
  <?php if (Auth::is('admin')): ?>
  <label>Organizer *<select name="organizer_id" required><?php foreach ($organizers as $o): ?>
    <option value="<?= $o['id'] ?>"<?= selected(old('organizer_id', $edit ? $e['organizer_id'] : Auth::id()), $o['id']) ?>><?= e($o['name']) ?></option><?php endforeach; ?></select><?= error_for('organizer_id') ?></label>
  <?php endif; ?>
  <label class="span2">Description *<textarea name="description" rows="6" required maxlength="5000"><?= e($v('description')) ?></textarea><?= error_for('description') ?></label>
  <label class="span2">Venue *<input name="venue" maxlength="200" required value="<?= e($v('venue')) ?>"><?= error_for('venue') ?></label>
  <label>Starts *<input type="datetime-local" name="start_datetime" required value="<?= e($dt('start_datetime')) ?>"><?= error_for('start_datetime') ?></label>
  <label>Ends *<input type="datetime-local" name="end_datetime" required value="<?= e($dt('end_datetime')) ?>"><?= error_for('end_datetime') ?></label>
  <label>Registration opens *<input type="datetime-local" name="registration_opens_at" required value="<?= e($dt('registration_opens_at')) ?>"><?= error_for('registration_opens_at') ?></label>
  <label>Registration closes *<input type="datetime-local" name="registration_closes_at" required value="<?= e($dt('registration_closes_at')) ?>"><?= error_for('registration_closes_at') ?>
    <small class="hint">Must be on or before the start time.</small></label>
  <label>Maximum capacity *<input type="number" name="capacity" min="1" max="100000" required value="<?= e($v('capacity')) ?>"><?= error_for('capacity') ?>
    <?php if ($edit): ?><small class="hint">Raising capacity automatically promotes waitlisted participants.</small><?php endif; ?></label>
  <label>Event image (JPG/PNG/WEBP, ≤ 2 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview><?= error_for('image') ?>
    <?php if ($edit && $e['image']): ?><img class="preview" src="<?= e(upload_url($e['image'])) ?>" alt=""><label class="inl"><input type="checkbox" name="remove_image" value="1"> Remove current image</label><?php endif; ?>
    <img class="preview" id="img-preview" hidden alt=""></label>
  </fieldset>
  <div class="span2 form-actions">
    <?php if (!$locked): ?>
      <?php if ($edit): ?><button class="btn">Save changes</button>
      <?php else: ?><button class="btn" name="action" value="draft">Save as draft</button> <button class="btn btn-accent" name="action" value="publish">Create &amp; publish</button><?php endif; ?>
    <?php endif; ?>
    <a class="btn btn-ghost" href="<?= url('manage/events') ?>">Back</a>
  </div>
</form>
