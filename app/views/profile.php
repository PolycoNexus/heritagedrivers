<section class="page">
  <p class="eyebrow">Mitglieder</p>
  <h1>Mein Profil</h1>
  <p>E-Mail: <?= e($member['email']) ?></p>
  <form class="form" method="post" action="/mitglieder/profil">
    <?= csrf_field() ?>
    <label>Name <input type="text" name="full_name" value="<?= e($member['full_name']) ?>" maxlength="190" autocomplete="name"></label>
    <p class="note">Passwort ändern (sonst leer lassen):</p>
    <label>Aktuelles Passwort <input type="password" name="current_password" autocomplete="current-password"></label>
    <label>Neues Passwort (mindestens 10 Zeichen) <input type="password" name="password" minlength="10" autocomplete="new-password"></label>
    <label>Neues Passwort wiederholen <input type="password" name="password2" minlength="10" autocomplete="new-password"></label>
    <button class="btn btn-gold btn-block" type="submit">Speichern</button>
  </form>
</section>
