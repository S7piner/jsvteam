<?php
require __DIR__ . '/inc/bootstrap.php';
$u = require_membre();
$uid = (int)$u['id'];

$mois = $_GET['m'] ?? date('Y-m');
if (!valid_mois($mois) || $mois > date('Y-m')) $mois = date('Y-m');
$fiches = fiches_mois($mois)[$uid] ?? [];
$r = resume_mois($u, $fiches, $mois);
$s = stats_personne($uid);

page_header('Mes heures', ['sub' => mois_label($mois), 'active' => 'historique', 'wide' => true]);
?>
<div class="toolbar">
  <?= nav_periode(mois_label($mois), '?m=' . mois_decale($mois, -1), $mois < date('Y-m') ? '?m=' . mois_decale($mois, 1) : null, $mois !== date('Y-m') ? 'historique.php' : null) ?>
</div>

<?= stats_mois($r) ?>

<div class="card flush">
  <h2>Feuille d'heures <span class="hs">Touchez un jour pour ouvrir la fiche</span></h2>
  <?= tableau_mois($u, $mois, $fiches, fn($d) => 'journee.php?date=' . $d) ?>
</div>

<div class="card">
  <h2>Depuis mon arrivée</h2>
  <dl class="kv">
    <dt>Jours pointés</dt><dd><?= $s['jours'] ?></dd>
    <dt>Retards</dt><dd><?= $s['retards'] ?></dd>
    <dt>Fiches envoyées</dt><dd><?= $s['envoyees'] ?></dd>
    <dt>Observations du DG</dt><dd><span style="color:var(--ok)">👍 <?= $s['pos'] ?></span> · <span style="color:var(--bad)">👎 <?= $s['neg'] ?></span></dd>
  </dl>
  <form method="get" action="journee.php" style="margin-top:14px">
    <label for="date">Ouvrir la fiche d'un autre jour</label>
    <div class="row"><input id="date" type="date" name="date" max="<?= e(today()) ?>" required><button class="btn sm" style="flex:none" type="submit">Ouvrir</button></div>
  </form>
</div>
<?php page_footer();
