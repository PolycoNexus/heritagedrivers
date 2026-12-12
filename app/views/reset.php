<section class="page">
  <p class="eyebrow">Mitglieder</p>
  <h1>Neues Passwort</h1>
  <form class="form" method="post" action="/passwort-neu">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <label>Neues Passwort (mindestens 10 Zeichen) <input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
    <label>Passwort wiederholen <input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
    <button class="btn btn-gold btn-block" type="submit">Passwort setzen</button>
  </form>
</section>
