<?php $next = $events[0] ?? null; $rest = array_slice($events, 1); ?>
<section id="top" class="wrap hero">
  <div class="hero-text">
    <div>
      <p class="eyebrow">Eine private Fahrergesellschaft</p>
      <h1>Automobile Kultur, <em>still</em> verstanden.</h1>
      <p class="lead">Für Fahrer, Geniesser und Enthusiasten klassischer britischer Automobile – gebaut, um gefahren zu werden.</p>
      <div class="actions">
        <a class="btn btn-gold" href="#k4">Aufnahme anfragen</a>
        <a class="btn" href="#k3">Nächste Ausfahrt</a>
      </div>
    </div>
    <nav class="chapters" aria-label="Kapitel">
      <a href="#k1"><span>01</span>Gesellschaft</a>
      <a href="#k2"><span>02</span>Philosophie</a>
      <a href="#k3"><span>03</span>Ausfahrten</a>
      <a href="#k4"><span>04</span>Mitgliedschaft</a>
    </nav>
  </div>
  <div class="mosaic">
    <img src="/assets/img/silver-cloud.jpg" alt="Rolls-Royce Silver Cloud am See">
    <img src="/assets/img/roadster.jpg" alt="Vorkriegs-Roadster mit Speichenrädern">
    <img src="/assets/img/road.jpg" alt="Blick über die Kühlerfigur auf eine Waldstrasse">
  </div>
</section>

<section id="k1" class="chapter">
  <div class="wrap">
    <p class="chapter-no" aria-hidden="true">01</p>
    <div class="chapter-body">
      <p class="eyebrow">Die Gesellschaft</p>
      <h2>Ein Kreis, keine Masse.</h2>
      <div class="cols">
        <p>The Heritage Drivers ist ein offiziell eingetragener Verein – definiert nicht durch Grösse, sondern durch Anspruch. Im Zentrum stehen bedeutende britische Automobile, insbesondere Bentley und Rolls-Royce, mit Augenmerk auf die Ingenieurskunst der Vorkriegszeit.</p>
        <p>Die Zugehörigkeit bestimmt sich nicht über die Marke, sondern über ein gemeinsames Verständnis. Getragen wird die Gesellschaft von Diskretion, gegenseitigem Respekt und einem gemeinsamen Niveau – ein Rahmen für Substanz, keine Bühne.</p>
      </div>
    </div>
  </div>
</section>

<section class="banner">
  <img src="/assets/img/ferry.jpg" alt="Klassische und moderne Rolls-Royce und Bentley auf einer Fähre">
  <blockquote>«Maschinen zur Bewegung – gebaut, um gefahren zu werden.»</blockquote>
</section>

<section id="k2" class="chapter">
  <div class="wrap">
    <p class="chapter-no" aria-hidden="true">02</p>
    <div class="chapter-body">
      <p class="eyebrow">Die Philosophie</p>
      <h2>Bewusst anders gedacht.</h2>
      <div class="trio">
        <div><h3>Der Fahrer</h3><p>Fahren, Erleben und Bewahren unter realen Bedingungen – statt statischer Präsentation.</p></div>
        <div><h3>Der Geniesser</h3><p>Zeit statt Tempo. Gute Strassen, gute Gesellschaft und Gespräche, die bleiben.</p></div>
        <div><h3>Der Enthusiast</h3><p>Das Automobil als technisches Kulturgut – Werkstattabende und mechanischer Austausch im Technischen Zirkel.</p></div>
      </div>
      <div class="pair">
        <img src="/assets/img/wraith.jpg" alt="Rolls-Royce Wraith auf der Fähre">
        <img src="/assets/img/continental.jpg" alt="Bentley Continental vor Bergkulisse">
      </div>
      <p class="brands">Rolls-Royce · Bentley · Jaguar · Aston Martin · Lagonda</p>
    </div>
  </div>
</section>

<section id="k3" class="chapter alt">
  <div class="wrap">
    <p class="chapter-no" aria-hidden="true">03</p>
    <div class="chapter-body">
      <p class="eyebrow">Ausfahrten</p>
      <h2>Die Saison</h2>
      <?php if (!$next): ?>
        <p class="note">Die nächsten Ausfahrten werden in Kürze bekannt gegeben.</p>
      <?php else: ?>
      <div class="drives">
        <article class="drive-main">
          <img src="<?= e($next['image_path'] ?: '/assets/img/road.jpg') ?>" alt="">
          <div>
            <p class="eyebrow">Nächste Ausfahrt · <?= e(date_de($next['event_date'], $next['end_date'])) ?></p>
            <h3><?= e($next['title']) ?></h3>
            <p><?= e(trim($next['location'] . ($next['short_description'] ? '. ' . $next['short_description'] : ''))) ?></p>
          </div>
        </article>
        <div class="drive-list">
          <?php foreach ($rest as $ev): ?>
          <div class="item">
            <p class="date"><?= e(date_de($ev['event_date'], $ev['end_date'])) ?></p>
            <p class="name"><?= e($ev['title']) ?></p>
            <p class="place"><?= e($ev['location']) ?></p>
          </div>
          <?php endforeach; ?>
          <p class="note">Roadbook und Anmeldung im Mitgliederbereich.</p>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section id="k4" class="chapter">
  <div class="wrap">
    <p class="chapter-no" aria-hidden="true">04</p>
    <div class="chapter-body split">
      <div>
        <p class="eyebrow">Mitgliedschaft</p>
        <h2 class="h2-sm">Zugang ist bewusst gewählt.</h2>
        <ol class="steps">
          <li><span>I</span>Diskrete Anfrage über das Formular</li>
          <li><span>II</span>Kennenlernen, gerne bei einer Ausfahrt</li>
          <li><span>III</span>Aufnahme durch den Vorstand</li>
        </ol>
      </div>
      <form class="form" method="post" action="/anfrage">
        <?= csrf_field() ?>
        <label>Name <input type="text" name="full_name" required maxlength="190" autocomplete="name"></label>
        <label>E-Mail <input type="email" name="email" required maxlength="190" autocomplete="email"></label>
        <label>Ihr Automobil <input type="text" name="vehicle" maxlength="255"></label>
        <label>Ein paar Worte zu Ihnen <textarea name="message" rows="3" maxlength="3000"></textarea></label>
        <label class="hp" aria-hidden="true">Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        <button class="btn btn-gold btn-block" type="submit">Anfrage senden</button>
      </form>
    </div>
  </div>
</section>
