<?php $me = current_member(); $f = flash(); ?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ? e($title) . ' – ' : '' ?>The Heritage Drivers</title>
<meta name="description" content="The Heritage Drivers – eine private Fahrergesellschaft für klassische britische Automobile. Für Fahrer, Geniesser und Enthusiasten.">
<link rel="icon" type="image/png" href="/assets/img/favicon.png">
<link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#0B0B0A">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta name="apple-mobile-web-app-title" content="Heritage Drivers">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&amp;family=Inter:wght@400;500;600&amp;display=swap">
<link rel="stylesheet" href="/assets/css/site.css">
</head>
<body>
<header class="site-header">
  <div class="wrap">
    <a class="brand" href="/"><img src="/assets/img/emblem.png" alt="" width="60" height="60"><span>The Heritage Drivers</span></a>
    <nav class="nav" aria-label="Hauptnavigation">
      <?php if ($me): ?>
        <a href="/mitglieder">Ausfahrten</a>
        <a href="/mitglieder/profil">Mein Profil</a>
        <?php if ($me['role'] === 'admin'): ?><a href="/admin">Verwaltung</a><?php endif; ?>
        <form method="post" action="/logout"><?= csrf_field() ?><button class="login" type="submit">Abmelden</button></form>
      <?php else: ?>
        <a href="/#k1">Gesellschaft</a>
        <a href="/#k2">Philosophie</a>
        <a href="/#k3">Ausfahrten</a>
        <a href="/#k4">Mitgliedschaft</a>
        <a class="login" href="/login">Login</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php if ($f): ?><div class="flash <?= $f['type'] === 'error' ? 'error' : '' ?>" role="status"><?= e($f['msg']) ?></div><?php endif; ?>
<main>
<?= $content ?>
</main>
<footer class="site-footer">
  <div class="wrap">
    <p>The Heritage Drivers · Eingetragener Verein · <?= e(cfg('club.seat', '')) ?></p>
    <p class="motto">Driven by passion. United by values.</p>
    <p class="links"><a href="/impressum">Impressum</a><a href="/datenschutz">Datenschutz</a></p>
  </div>
</footer>
</body>
</html>
