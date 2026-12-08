<?php
require __DIR__ . '/inc/bootstrap.php';
$dg = require_dg();

$jour = $_GET['date'] ?? today();
if (!valid_date($jour) || $jour > today()) $jour = today();

$people = membres();
$fiches = fiches_du_jour($jour);
$presents = $retards = $envoyees = 0;
foreach ($people as $p) {
    $f = $fiches[(int)$p['id']] ?? null;
    if ($f && $f['arrivee']) { $presents++; if (is_late($f['arrivee'])) $retards++; }
    if ($f && $f['statut'] === 'envoyee') $envoyees++;
}
/* Fiches envoyées pas encore lues (tous les jours) */
$aLire = array_filter(toutes_fiches(), fn($f) => $f['statut'] === 'envoyee' && !$f['vue_dg_at'] && isset($people[(string)$f['user_id']]));
usort($aLire, fn($a, $b) => strcmp((string)$b['envoyee_at'], (string)$a['envoyee_at']));
/* Observations envoyées par le personnel, pas encore lues */
$obsALire = [];
foreach (toutes_fiches() as $x) {
    if (!isset($people[(string)$x['user_id']])) continue;
    $n = count(array_filter($x['obs_membre'] ?? [], fn($o) => empty($o['lue_at'])));
    if ($n) $obsALire[] = ['fiche' => $x, 'n' => $n, 'last' => max(array_column($x['obs_membre'], 'created_at'))];
}
usort($obsALire, fn($a, $b) => strcmp($b['last'], $a['last']));

$prev = date('Y-m-d', strtotime($jour . ' -1 day'));
$next = date('Y-m-d', strtotime($jour . ' +1 day'));
$isToday = $jour === today();
$absents = 0;
foreach ($people as $p) if (est_absence($p, $jour, $fiches[(int)$p['id']] ?? null)) $absents++;
$minutes = array_sum(array_map(fn($f) => duree_min($f) ?? 0, $fiches));

page_header($isToday ? "Aujourd'hui" : fmt_date($jour, true), ['sub' => $isToday ? fmt_date($jour, true) . ' · mise à jour automatique' : 'Pointages de la journée', 'active' => 'dg', 'wide' => true,
    'actions' => '<a class="btn sm ghost" href="dg-pointages.php?m=' . e(substr($jour, 0, 7)) . '">' . icon('cal') . 'Voir le mois</a>']);
?>
<div class="toolbar">
  <div class="datenav">
    <a class="arr" href="?date=<?= e($prev) ?>" aria-label="Jour précédent">‹</a>
    <form method="get"><input type="date" name="date" value="<?= e($jour) ?>" max="<?= e(today()) ?>" onchange="this.form.submit()" aria-label="Choisir une date"></form>
    <?php if (!$isToday): ?><a class="arr" href="?date=<?= e($next) ?>" aria-label="Jour suivant">›</a><?php else: ?><span class="arr off">›</span><?php endif; ?>
  </div>
  <?php if (!$isToday): ?><a class="btn sm ghost" href="dg.php">Aujourd'hui</a><?php endif; ?>
</div>

<div class="stats s4">
  <div class="stat ok"><span>Présents</span><b><?= $presents ?> <small style="display:inline;font-size:15px">/ <?= count($people) ?></small></b><small><?= $isToday ? 'Arrivés aujourd\'hui' : 'Ce jour-là' ?></small></div>
  <div class="stat <?= $retards ? 'bad' : '' ?>"><span>En retard</span><b><?= $retards ?></b><small>Après <?= e(heure_limite()) ?></small></div>
  <div class="stat <?= ($isToday ? count($people) - $presents : $absents) ? 'warn' : '' ?>"><span><?= $isToday ? 'Pas encore arrivés' : 'Absents' ?></span><b><?= $isToday ? count($people) - $presents : $absents ?></b><small><?= est_jour_travail($jour) ? 'Jour de travail' : 'Jour non travaillé' ?></small></div>
  <div class="stat"><span>Fiches envoyées</span><b><?= $envoyees ?></b><small><?= e(fmt_duree($minutes)) ?> travaillées au total</small></div>
</div>

<?php if ($aLire || $obsALire): ?>
<div class="grid2">
<?php if ($aLire): ?>
<div class="card flush list">
  <h2>Nouvelles fiches à lire <span class="badge warn"><?= count($aLire) ?></span></h2>
  <?php foreach (array_slice($aLire, 0, 30) as $a): $p = $people[(string)$a['user_id']]; ?>
    <a class="item" href="dg-fiche.php?u=<?= (int)$p['id'] ?>&d=<?= e($a['jour']) ?>">
      <div class="avatar"><?= e(initiales($p)) ?></div>
      <div class="grow"><div class="title"><?= e(nom_complet($p)) ?></div><div class="sub">Fiche du <?= e(fmt_date($a['jour'])) ?> · envoyée le <?= e(fmt_dt($a['envoyee_at'])) ?></div></div>
      <span class="badge warn">Nouveau</span>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($obsALire): ?>
<div class="card flush list">
  <h2>Nouvelles observations du personnel <span class="badge warn"><?= array_sum(array_column($obsALire, 'n')) ?></span></h2>
  <?php foreach (array_slice($obsALire, 0, 30) as $a): $p = $people[(string)$a['fiche']['user_id']]; ?>
    <a class="item" href="dg-fiche.php?u=<?= (int)$p['id'] ?>&d=<?= e($a['fiche']['jour']) ?>">
      <div class="avatar"><?= e(initiales($p)) ?></div>
      <div class="grow"><div class="title"><?= e(nom_complet($p)) ?></div><div class="sub"><?= $a['n'] ?> observation<?= $a['n'] > 1 ? 's' : '' ?> · <?= e(fmt_date($a['fiche']['jour'])) ?> · dernière le <?= e(fmt_dt($a['last'])) ?></div></div>
      <span class="badge warn">Nouveau</span>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<?php endif; ?>

<div class="card flush">
  <h2>Pointages du <?= e(fmt_date($jour, true)) ?></h2>
  <?php if (!$people): ?>
    <div class="empty">Personne n'est encore inscrit.<br>Les employés et stagiaires créent leur compte depuis la page d'accueil.</div>
  <?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Personne</th><th>Arrivée</th><th>Départ</th><th class="r">Durée</th><th class="hide-sm">Compte rendu</th></tr></thead>
    <tbody>
    <?php
    /* Présents d'abord (par heure d'arrivée), puis les autres */
    $ordre = $people;
    uasort($ordre, function ($a, $b) use ($fiches) {
        $x = $fiches[(int)$a['id']]['arrivee'] ?? '99'; $y = $fiches[(int)$b['id']]['arrivee'] ?? '99';
        return strcmp($x, $y) ?: strcmp(nom_complet($a), nom_complet($b));
    });
    foreach ($ordre as $p): $f = $fiches[(int)$p['id']] ?? null; $url = 'dg-fiche.php?u=' . (int)$p['id'] . '&d=' . $jour;
        $n = count($f['observations'] ?? []); $nm = count($f['obs_membre'] ?? []); ?>
      <tr data-href="<?= e($url) ?>">
        <td><a class="who" href="<?= e($url) ?>"><span class="avatar"><?= e(initiales($p)) ?></span><span><?= e(nom_complet($p)) ?><small><?= e($p['statut']) ?><?= $p['poste'] ? ' · ' . e($p['poste']) : '' ?></small></span></a></td>
        <?php if (!empty($f['arrivee'])): ?>
          <td><?= cell_arrivee($f['arrivee']) ?></td>
          <td><?= cell_depart($f, $jour) ?></td>
          <td class="r"><b class="num"><?= e(fmt_duree(duree_min($f))) ?></b></td>
        <?php elseif (est_absence($p, $jour, $f)): ?>
          <td colspan="3"><span class="badge bad">Absent</span></td>
        <?php else: ?>
          <td colspan="3"><span class="muted"><?= $isToday ? 'Pas encore arrivé' : '—' ?></span></td>
        <?php endif; ?>
        <td class="hide-sm"><?= status_badge($f) ?><?= $n ? ' <span class="badge">' . $n . ' obs. DG</span>' : '' ?><?= $nm ? ' <span class="badge info">' . $nm . ' obs.</span>' : '' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<?php if ($isToday): ?>
<script>
/* Rafraîchit la page toutes les 30 secondes pour voir les pointages en direct */
setInterval(function () { if (document.visibilityState === 'visible' && !document.activeElement.matches('input,textarea,select')) location.reload(); }, 30000);
</script>
<?php endif; ?>
<?php page_footer();
