<section class="wrap members">
  <div>
    <p class="eyebrow">Willkommen zurück</p>
    <h1><?= e($member['full_name'] ?: $member['email']) ?></h1>
  </div>

  <div>
    <h2 class="h2-sm">Kommende Ausfahrten</h2>
    <?php if (!$events): ?>
      <p class="note">Zurzeit sind keine Ausfahrten ausgeschrieben.</p>
    <?php endif; ?>
    <div class="form">
    <?php foreach ($events as $ev):
        $n = (int) $ev['participants'];
        $full = $ev['max_participants'] && $n >= (int) $ev['max_participants'] && !$ev['joined']; ?>
      <article class="card" id="e-<?= e($ev['id']) ?>">
        <div class="when"><b><?= e((new DateTimeImmutable($ev['event_date']))->format('j.')) ?></b><span class="badge"><?= e(MONTHS_DE[(int) (new DateTimeImmutable($ev['event_date']))->format('n')]) ?></span></div>
        <div class="what">
          <h3><?= e($ev['title']) ?></h3>
          <p><?= e(date_de($ev['event_date'], $ev['end_date'])) ?> · <?= e($ev['location']) ?></p>
          <?php if ($ev['long_description'] || $ev['short_description']): ?><p><?= nl2br(e($ev['long_description'] ?: $ev['short_description'])) ?></p><?php endif; ?>
          <p><?= $n ?> <?= $n === 1 ? 'Teilnehmer' : 'Teilnehmende' ?><?= $ev['max_participants'] ? ' von ' . (int) $ev['max_participants'] : '' ?>
            <?php foreach ($files[$ev['id']] ?? [] as $file): ?> · <a href="/mitglieder/datei?id=<?= (int) $file['id'] ?>"><?= e($file['file_name']) ?></a><?php endforeach; ?></p>
        </div>
        <div class="act">
          <?php if ($ev['joined']): ?><span class="joined">Angemeldet</span><?php endif; ?>
          <?php if ($full): ?>
            <span class="badge">Ausgebucht</span>
          <?php else: ?>
          <form method="post" action="/mitglieder/teilnahme">
            <?= csrf_field() ?>
            <input type="hidden" name="event_id" value="<?= e($ev['id']) ?>">
            <button class="btn <?= $ev['joined'] ? '' : 'btn-gold' ?>" type="submit"><?= $ev['joined'] ? 'Abmelden' : 'Teilnehmen' ?></button>
          </form>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
  </div>
</section>
