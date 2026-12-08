<?php
require __DIR__ . '/inc/bootstrap.php';
if ($u = current_user()) redirect(home_url($u));
$entreprise = setting('entreprise', 'JSV COMMUNICATION');
page_header('Accueil', ['bare' => true, 'noflash' => true]);
?>
<div class="lp">
  <header class="lp-nav">
    <div class="brandbar"><div class="logo-sm">JSV</div><span><?= e($entreprise) ?></span></div>
    <div class="lp-links">
      <a class="btn sm outline-light" href="connexion.php">Se connecter</a>
      <a class="btn sm accent hide-xs" href="inscription.php">Créer mon compte</a>
    </div>
  </header>

  <section class="lp-hero">
    <div class="lp-copy">
      <span class="lp-tag">Pointage · Comptes rendus · Suivi</span>
      <h1>Je scanne,<br><em>je suis pointé.</em></h1>
      <p>Arrivées et départs par code QR, compte rendu de chaque journée et suivi par la direction, dans une seule plateforme pour les employés et les stagiaires.</p>
      <div class="lp-cta">
        <a class="btn light" href="connexion.php">Se connecter</a>
        <a class="btn outline-light" href="inscription.php">Créer mon compte</a>
      </div>
    </div>
    <div class="lp-visual" aria-hidden="true">
      <div class="mock">
        <div class="mock-head"><span>Bonjour Ana 👋</span><small><?= e(fmt_date(today())) ?></small></div>
        <div class="mock-hours">
          <div><small>Arrivée</small><b class="ok">08:52</b></div>
          <div><small>Départ</small><b>17:30</b></div>
          <div><small>Durée</small><b>8h38</b></div>
        </div>
        <div class="mock-btns"><span class="mb a">➡️ Arrivée</span><span class="mb d">🏁 Départ</span></div>
        <div class="mock-week">
          <div class="mw-h">Semaine du 1 au 5 · <b>41h20</b></div>
          <div class="mw-r"><span>Lun. 1</span><b class="ok">08:41</b><span>17:35</span><b>8h54</b></div>
          <div class="mw-r"><span>Mar. 2</span><b class="bad">09:12</b><span>17:40</span><b>8h28</b></div>
          <div class="mw-r"><span>Mer. 3</span><b class="ok">08:55</b><span>17:20</span><b>8h25</b></div>
        </div>
      </div>
    </div>
  </section>
</div>

<div class="lp-body">
  <?php foreach (flashes() as [$type, $msg]): ?><div class="flash <?= e($type) ?>"><?= e($msg) ?></div><?php endforeach; ?>

  <div class="section-title">Ce que fait la plateforme</div>
  <div class="lp-grid">
    <div class="card feature"><div class="ico"><?= icon('qr') ?></div><div><h3>Pointage par code QR</h3>
      <p class="muted">Un code QR est affiché à l'entrée. On le scanne avec l'appareil photo du téléphone, puis on choisit « Arrivée » ou « Départ ».</p></div></div>
    <div class="card feature"><div class="ico"><?= icon('doc') ?></div><div><h3>Compte rendu de la journée</h3>
      <p class="muted">Ce que j'ai compris, mes réalisations, mes difficultés, et autant d'observations que nécessaire pour le DG.</p></div></div>
    <div class="card feature"><div class="ico"><?= icon('cal') ?></div><div><h3>Heures bien organisées</h3>
      <p class="muted">Arrivées, départs, durées et retards regroupés par semaine et par mois, pour chacun et pour toute l'équipe.</p></div></div>
  </div>

  <div class="section-title">Comment ça marche</div>
  <div class="card steps lp-steps">
    <div class="step"><div><b>Je crée mon compte</b><p class="muted">Nom, prénom, téléphone, statut et mot de passe, une seule fois.</p></div></div>
    <div class="step"><div><b>Je scanne le QR à l'entrée</b><p class="muted">Puis j'appuie sur « Arrivée ». Le soir : nouveau scan, puis « Départ ».</p></div></div>
    <div class="step"><div><b>J'envoie ma fiche au DG</b><p class="muted">Je remplis mon compte rendu et je l'envoie. Le DG le lit et me fait ses retours.</p></div></div>
  </div>
  <div class="foot">© <?= date('Y') ?> <?= e($entreprise) ?> · Suivi du personnel</div>
</div>
<?php page_footer();
