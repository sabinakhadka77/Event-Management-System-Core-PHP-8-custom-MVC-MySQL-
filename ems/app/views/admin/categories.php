<h1>Event categories</h1>
<div class="two-col">
<section class="card"><h2>Add category</h2><form method="post" action="<?= url('admin/categories') ?>"><?= csrf_field() ?>
  <label>Name<input name="name" required maxlength="80"></label><label>Description<input name="description" maxlength="255"></label><button class="btn">Add</button></form></section>
<section class="card table-wrap"><table><thead><tr><th>Category</th><th>Events</th><th></th></tr></thead><tbody>
<?php foreach ($cats as $c): ?><tr><td colspan="3">
  <form class="inline-form" method="post" action="<?= url('admin/categories/' . $c['id']) ?>"><?= csrf_field() ?>
    <input name="name" value="<?= e($c['name']) ?>" required maxlength="80"><input name="description" value="<?= e($c['description']) ?>" placeholder="Description" maxlength="255">
    <span class="chip"><?= (int)$c['event_count'] ?> events</span><button class="btn btn-sm">Save</button></form>
  <form method="post" action="<?= url('admin/categories/' . $c['id'] . '/delete') ?>" data-confirm="Delete this category?"><?= csrf_field() ?><button class="btn btn-sm btn-danger">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></section></div>
