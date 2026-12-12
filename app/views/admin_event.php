<?php $ev = $event ?? []; ?>
<section class="page">
  <p class="eyebrow"><a href="/admin#ausfahrten">Verwaltung</a></p>
  <h1><?= e($title) ?></h1>
  <form class="form" method="post" action="/admin/event" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($ev['id'] ?? '') ?>">
    <label>Titel <input type="text" name="title" required maxlength="190" value="<?= e($ev['title'] ?? '') ?>"></label>
    <label>Datum <input type="date" name="event_date" required value="<?= e($ev['event_date'] ?? '') ?>"></label>
    <label>Enddatum (bei mehrtägigen Ausfahrten) <input type="date" name="end_date" value="<?= e($ev['end_date'] ?? '') ?>"></label>
    <label>Ort / Route <input type="text" name="location" maxlength="255" value="<?= e($ev['location'] ?? '') ?>"></label>
    <label>Kurzbeschreibung (öffentlich) <input type="text" name="short_description" maxlength="500" value="<?= e($ev['short_description'] ?? '') ?>"></label>
    <label>Ausführliche Beschreibung (nur Mitglieder) <textarea name="long_description" rows="6"><?= e($ev['long_description'] ?? '') ?></textarea></label>
    <label>Max. Teilnehmende (leer = unbegrenzt) <input type="number" name="max_participants" min="1" value="<?= e(isset($ev['max_participants']) ? (string) $ev['max_participants'] : '') ?>"></label>
    <label>Bild (öffentlich, JPG/PNG/WebP) <input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
    <label>Roadbook / Datei (nur Mitglieder, PDF/GPX/JPG/PNG) <input type="file" name="file" accept=".pdf,.gpx,.jpg,.jpeg,.png"></label>
    <label class="check"><input type="checkbox" name="archived" <?= !empty($ev['archived']) ? 'checked' : '' ?>> Archiviert (nicht mehr anzeigen)</label>
    <button class="btn btn-gold btn-block" type="submit">Speichern</button>
  </form>
</section>
