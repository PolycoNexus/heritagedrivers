<section class="page">
  <p class="eyebrow">Mitglieder</p>
  <h1>Mitglieder-Login</h1>
  <p>Ausschliesslich für aufgenommene Mitglieder der Gesellschaft.</p>
  <form class="form" method="post" action="/login">
    <?= csrf_field() ?>
    <label>E-Mail <input type="email" name="email" required autocomplete="username"></label>
    <label>Passwort <input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-gold btn-block" type="submit">Anmelden</button>
  </form>
  <p class="note"><a href="/passwort-vergessen">Passwort vergessen?</a></p>
</section>
