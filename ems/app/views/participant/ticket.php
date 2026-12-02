<div class="ticket">
  <div class="ticket-head"><?= e(config('app_name')) ?> · Event Ticket</div>
  <h1><?= e($r['title']) ?></h1>
  <p>📅 <?= fmt_dt($r['start_datetime']) ?> – <?= fmt_dt($r['end_datetime'], 'h:i A') ?><br>📍 <?= e($r['venue']) ?></p>
  <p><strong><?= e($r['name']) ?></strong><br><small><?= e($r['email']) ?></small></p>
  <div class="ticket-code"><?= e($r['ticket_code']) ?></div>
  <p class="muted">Show this code at the entrance. One ticket per person.</p>
  <button class="btn no-print" onclick="window.print()">Print ticket</button>
</div>
