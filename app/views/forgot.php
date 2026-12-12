<section class="page">
  <p class="eyebrow">Mitglieder</p>
  <h1>Passwort vergessen</h1>
  <p>Geben Sie Ihre E-Mail-Adresse an. Sie erhalten einen Link, um ein neues Passwort zu setzen.</p>
  <form class="form" method="post" action="/passwort-vergessen">
    <?= csrf_field() ?>
    <label>E-Mail <input type="email" name="email" required autocomplete="email"></label>
    <button class="btn btn-gold btn-block" type="submit">Link senden</button>
  </form>
</section>
