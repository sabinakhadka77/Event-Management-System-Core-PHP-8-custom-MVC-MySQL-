<section class="hero">
  <h1>Discover events</h1><p>Browse upcoming conferences, workshops, concerts and meetups.</p>
  <form class="filters" method="get" action="<?= url('events') ?>">
    <input type="search" name="q" placeholder="Search title, description or venue…" value="<?= e($f['q']) ?>">
    <select name="category"><option value="">All categories</option>
      <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"<?= selected($f['category'], $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
    <select name="when">
      <?php foreach (['upcoming' => 'Upcoming', 'open' => 'Open for registration', 'past' => 'Past', 'all' => 'All'] as $k => $l): ?>
        <option value="<?= $k ?>"<?= selected($f['when'], $k) ?>><?= $l ?></option><?php endforeach; ?></select>
    <label class="inl">From <input type="date" name="from" value="<?= e($f['from']) ?>"></label>
    <label class="inl">To <input type="date" name="to" value="<?= e($f['to']) ?>"></label>
    <button class="btn">Search</button> <a class="btn btn-ghost" href="<?= url('events') ?>">Reset</a>
  </form>
</section>
<p class="muted"><?= (int)$total ?> event(s) found</p>
<?php if (!$events): ?><div class="card empty">No events match your search.</div><?php endif; ?>
<div class="grid">
<?php foreach ($events as $e): $full = $e['registered_count'] >= $e['capacity']; ?>
  <article class="event-card">
    <a href="<?= url('events/' . $e['id']) ?>" class="thumb" style="<?= $e['image'] ? 'background-image:url(' . e(upload_url($e['image'])) . ')' : '' ?>">
      <?php if (!$e['image']): ?><span><?= e(mb_substr($e['category_name'], 0, 1)) ?></span><?php endif; ?>
      <em><?= status_badge($e['effective_status']) ?></em>
    </a>
    <div class="body">
      <small class="cat"><?= e($e['category_name']) ?></small>
      <h3><a href="<?= url('events/' . $e['id']) ?>"><?= e($e['title']) ?></a></h3>
      <p class="meta">📅 <?= fmt_dt($e['start_datetime']) ?><br>📍 <?= e($e['venue']) ?></p>
      <?= capacity_bar((int)$e['registered_count'], (int)$e['capacity']) ?>
      <?php if ($full && $e['effective_status'] === 'scheduled'): ?><small class="warn-text">Full – waiting list available</small><?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?= paginate_links($page, $pages, array_filter(['q' => $f['q'], 'category' => $f['category'], 'when' => $f['when'], 'from' => $f['from'], 'to' => $f['to']])) ?>
