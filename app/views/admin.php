<?php
$statusDe = ['new' => 'Neu', 'reviewed' => 'Geprüft', 'accepted' => 'Aufgenommen', 'declined' => 'Abgelehnt'];
$btn = function (string $action, string $field, string $id, string $label, string $url): string {
    return '<form method="post" action="' . $url . '">' . csrf_field()
        . '<input type="hidden" name="id" value="' . e($id) . '"><input type="hidden" name="action" value="' . e($action) . '">'
        . '<button class="btn btn-small" type="submit">' . e($label) . '</button></form>';
};
?>
<section class="wrap members">
  <div>
    <p class="eyebrow">Vorstand</p>
    <h1>Verwaltung</h1>
  </div>

  <div id="anfragen">
    <h2 class="h2-sm">Aufnahmeanfragen</h2>
    <div class="table-box"><table>
      <thead><tr><th>Datum</th><th>Name</th><th>Fahrzeug / Nachricht</th><th>Status</th><th>Aktion</th></tr></thead>
      <tbody>
      <?php foreach ($enquiries as $q): ?>
        <tr>
          <td><?= e(date('d.m.Y', strtotime($q['created_at']))) ?></td>
          <td><?= e($q['full_name']) ?><br><a href="mailto:<?= e($q['email']) ?>"><?= e($q['email']) ?></a></td>
          <td><?= e($q['vehicle']) ?><?= $q['message'] ? '<br>' . nl2br(e($q['message'])) : '' ?></td>
          <td><span class="badge"><?= e($statusDe[$q['status']] ?? $q['status']) ?></span></td>
          <td><?php if (in_array($q['status'], ['new', 'reviewed'], true)): ?>
            <?= $btn('accept', 'id', (string) $q['id'], 'Aufnehmen', '/admin/anfrage') ?>
            <?php if ($q['status'] === 'new'): ?><?= $btn('reviewed', 'id', (string) $q['id'], 'Geprüft', '/admin/anfrage') ?><?php endif; ?>
            <?= $btn('declined', 'id', (string) $q['id'], 'Ablehnen', '/admin/anfrage') ?>
          <?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$enquiries): ?><tr><td colspan="5">Keine Anfragen.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>

  <div id="mitglieder">
    <h2 class="h2-sm">Mitglieder</h2>
    <div class="table-box"><table>
      <thead><tr><th>Name</th><th>E-Mail</th><th>Rolle</th><th>Status</th><th>Letzter Login</th><th>Aktion</th></tr></thead>
      <tbody>
      <?php foreach ($members as $m): ?>
        <tr>
          <td><?= e($m['full_name']) ?></td>
          <td><?= e($m['email']) ?></td>
          <td><?= $m['role'] === 'admin' ? 'Admin' : 'Mitglied' ?></td>
          <td><span class="badge"><?= $m['approved'] ? 'Freigegeben' : 'Gesperrt' ?></span></td>
          <td><?= $m['last_login_at'] ? e(date('d.m.Y', strtotime($m['last_login_at']))) : '–' ?></td>
          <td>
            <?= $m['approved'] ? $btn('revoke', 'id', $m['id'], 'Sperren', '/admin/mitglied') : $btn('approve', 'id', $m['id'], 'Freigeben', '/admin/mitglied') ?>
            <?= $m['role'] === 'admin' ? $btn('make_member', 'id', $m['id'], 'Admin entfernen', '/admin/mitglied') : $btn('make_admin', 'id', $m['id'], 'Zum Admin', '/admin/mitglied') ?>
            <?= $btn('invite', 'id', $m['id'], 'Passwort-Link senden', '/admin/mitglied') ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <div id="ausfahrten">
    <h2 class="h2-sm">Ausfahrten</h2>
    <p><a class="btn btn-gold" href="/admin/event">Neue Ausfahrt</a></p>
    <div class="table-box"><table>
      <thead><tr><th>Datum</th><th>Titel</th><th>Ort</th><th>Teilnehmende</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($events as $ev): ?>
        <tr>
          <td><?= e(date('d.m.Y', strtotime($ev['event_date']))) ?></td>
          <td><?= e($ev['title']) ?></td>
          <td><?= e($ev['location']) ?></td>
          <td><?= (int) $ev['participants'] ?><?= $ev['max_participants'] ? ' / ' . (int) $ev['max_participants'] : '' ?></td>
          <td><span class="badge"><?= $ev['archived'] ? 'Archiviert' : 'Aktiv' ?></span></td>
          <td><a href="/admin/event?id=<?= e($ev['id']) ?>">Bearbeiten</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</section>
