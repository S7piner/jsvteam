<?php
/* =========================================================
   POINTAGES DU MOIS (DG) — récapitulatif par personne
   + grille de toutes les heures (personnes × jours)
   ========================================================= */
require __DIR__ . '/inc/bootstrap.php';
$dg = require_dg();

$mois = $_GET['m'] ?? date('Y-m');
if (!valid_mois($mois) || $mois > date('Y-m')) $mois = date('Y-m');
$fm = fiches_mois($mois);
$jours = jours_du_mois($mois);

/* Personnes actives + anciennes personnes qui ont pointé ce mois-là */
$people = array_filter(membres(false), fn($p) => (!empty($p['actif']) && debut_personne($p) <= end($jours)) || !empty($fm[(int)$p['id']]));
$resumes = [];
$tot = ['presents' => 0, 'minutes' => 0, 'retards' => 0, 'absences' => 0];
foreach ($people as $p) {
    $r = resume_mois($p, $fm[(int)$p['id']] ?? [], $mois);
    $resumes[(int)$p['id']] = $r;
    foreach ($tot as $k => $_) $tot[$k] += $r[$k];
}
$ponct = $tot['presents'] ? (int)round(100 * ($tot['presents'] - $tot['retards']) / $tot['presents']) : null;

$export = 'dg-export.php?du=' . $mois . '-01&au=' . min(end($jours), today());
page_header('Pointages', ['sub' => 'Heures de tout le personnel', 'active' => 'pointages', 'wide' => true,
    'actions' => '<a class="btn sm ghost" href="' . e($export) . '">' . icon('dl') . 'Exporter le mois (Excel)</a>']);
?>
<div class="toolbar">
  <?= nav_periode(mois_label($mois), '?m=' . mois_decale($mois, -1), $mois < date('Y-m') ? '?m=' . mois_decale($mois, 1) : null, $mois !== date('Y-m') ? 'dg-pointages.php' : null) ?>
  <span class="sp"></span>
  <span class="muted">Heure d'arrivée attendue : <b><?= e(heure_limite()) ?></b></span>
</div>

<div class="stats s4">
  <div class="stat"><span>Présences cumulées</span><b><?= $tot['presents'] ?></b><small><?= count($people) ?> personne<?= count($people) > 1 ? 's' : '' ?> suivie<?= count($people) > 1 ? 's' : '' ?></small></div>
  <div class="stat"><span>Heures travaillées</span><b><?= e(fmt_duree($tot['minutes'])) ?></b><small>Toutes personnes confondues</small></div>
  <div class="stat <?= $tot['retards'] ? 'bad' : '' ?>"><span>Retards</span><b><?= $tot['retards'] ?></b><small>Ponctualité <?= $ponct === null ? '—' : $ponct . ' %' ?></small></div>
  <div class="stat <?= $tot['absences'] ? 'warn' : '' ?>"><span>Absences</span><b><?= $tot['absences'] ?></b><small>Jours de travail sans pointage</small></div>
</div>

<div class="card flush">
  <h2>Récapitulatif par personne <span class="hs"><?= e(mois_label($mois)) ?></span></h2>
  <?php if (!$people): ?><div class="empty">Personne à afficher pour ce mois.</div><?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Personne</th><th class="r">Présents</th><th class="r">Absences</th><th class="r">Retards</th><th class="r">Heures</th><th class="r hide-sm">Moy. / jour</th><th class="r hide-sm">Arrivée moy.</th><th class="r hide-sm">Départ moy.</th><th class="r hide-sm">Fiches</th></tr></thead>
    <tbody>
    <?php foreach ($people as $p): $r = $resumes[(int)$p['id']]; $url = 'dg-personne.php?id=' . (int)$p['id'] . '&m=' . $mois; ?>
      <tr data-href="<?= e($url) ?>">
        <td><a class="who" href="<?= e($url) ?>"><span class="avatar"><?= e(initiales($p)) ?></span><span><?= e(nom_complet($p)) ?><small><?= e($p['statut']) ?><?= empty($p['actif']) ? ' · désactivé' : '' ?></small></span></a></td>
        <td class="r"><b><?= $r['presents'] ?></b></td>
        <td class="r"><?= $r['absences'] ? '<span class="t bad">' . $r['absences'] . '</span>' : '<span class="t none">0</span>' ?></td>
        <td class="r"><?= $r['retards'] ? '<span class="t bad">' . $r['retards'] . '</span> <span class="late">' . e(fmt_min($r['retard_min'])) . '</span>' : '<span class="t none">0</span>' ?></td>
        <td class="r"><b><?= e(fmt_duree($r['minutes'])) ?></b></td>
        <td class="r hide-sm"><?= e(fmt_duree($r['moyenne_jour'])) ?></td>
        <td class="r hide-sm"><?= e(fmt_hm_min($r['arrivee_moy'])) ?></td>
        <td class="r hide-sm"><?= e(fmt_hm_min($r['depart_moy'])) ?></td>
        <td class="r hide-sm"><?= $r['envoyees'] ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td>Total</td><td class="r"><?= $tot['presents'] ?></td><td class="r"><?= $tot['absences'] ?></td><td class="r"><?= $tot['retards'] ?></td><td class="r"><?= e(fmt_duree($tot['minutes'])) ?></td><td class="hide-sm" colspan="4"></td></tr></tfoot>
  </table></div>
  <?php endif; ?>
</div>

<?php if ($people): ?>
<div class="card flush">
  <h2>Grille des heures <span class="hs">Arrivée en haut, départ en dessous · cliquez sur une case pour ouvrir la fiche</span></h2>
  <div class="mgrid-wrap"><table class="mgrid">
    <thead><tr>
      <th class="pcol">Personne</th>
      <?php foreach ($jours as $d): $ts = strtotime($d); ?>
        <th class="<?= est_jour_travail($d) ? '' : 'we' ?> <?= $d === today() ? 'today' : '' ?>"><?= mb_substr(JOURS[(int)date('w', $ts)], 0, 3) ?><b><?= (int)date('j', $ts) ?></b></th>
      <?php endforeach; ?>
      <th class="tot">Total</th>
    </tr></thead>
    <tbody>
    <?php foreach ($people as $p): $pf = $fm[(int)$p['id']] ?? []; ?>
      <tr>
        <th class="pcol"><a href="dg-personne.php?id=<?= (int)$p['id'] ?>&m=<?= e($mois) ?>"><?= e(nom_complet($p)) ?></a><small><?= $resumes[(int)$p['id']]['presents'] ?> j · <?= $resumes[(int)$p['id']]['retards'] ?> ret.</small></th>
        <?php foreach ($jours as $d): $f = $pf[$d] ?? null; $we = !est_jour_travail($d); $url = 'dg-fiche.php?u=' . (int)$p['id'] . '&d=' . $d; ?>
          <?php if (!empty($f['arrivee'])): ?>
            <td class="<?= $we ? 'we' : '' ?>"><a class="c <?= is_late($f['arrivee']) ? 'bad' : 'ok' ?>" href="<?= e($url) ?>" title="<?= e(fmt_date($d)) ?> · <?= e(hm($f['arrivee'])) ?> → <?= e(hm($f['depart']) ?: '—') ?> (<?= e(fmt_duree(duree_min($f))) ?>)"><b><?= e(hm($f['arrivee'])) ?></b><small><?= e(hm($f['depart']) ?: '··:··') ?></small></a></td>
          <?php elseif (est_absence($p, $d, $f)): ?>
            <td class="abs"><a href="<?= e($url) ?>" title="<?= e(fmt_date($d)) ?> · absent">ABS</a></td>
          <?php else: ?>
            <td class="<?= $we ? 'we' : '' ?>"></td>
          <?php endif; ?>
        <?php endforeach; ?>
        <td class="tot"><?= e(fmt_duree($resumes[(int)$p['id']]['minutes'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="legend">
    <span><i style="background:var(--okbg)"></i>Arrivée à l'heure (≤ <?= e(heure_limite()) ?>)</span>
    <span><i style="background:#fff6f5;border-color:#f3c5c2"></i>Arrivée en retard</span>
    <span><i style="background:repeating-linear-gradient(135deg,#fff 0 3px,#fdf0ef 3px 6px)"></i>Absent</span>
    <span><i style="background:#eef1f6"></i>Jour non travaillé</span>
    <span>··:·· = départ non pointé</span>
  </div>
</div>
<?php endif; ?>
<?php page_footer();
