<?php
require __DIR__ . '/inc/bootstrap.php';
$dg = require_dg();

$filtre = $_GET['f'] ?? 'actifs';
$all = membres(false);
$people = array_filter($all, function ($p) use (&$filtre) {
    if ($filtre === 'inactifs') return empty($p['actif']);
    if ($filtre === 'Employé' || $filtre === 'Stagiaire') return !empty($p['actif']) && $p['statut'] === $filtre;
    $filtre = 'actifs';
    return !empty($p['actif']);
});

$tabs = ['actifs' => 'Tous', 'Employé' => 'Employés', 'Stagiaire' => 'Stagiaires', 'inactifs' => 'Désactivés'];
$mois = date('Y-m');
$fm = fiches_mois($mois);
page_header('Personnel', ['sub' => count($people) . ' personne(s)', 'active' => 'personnel', 'wide' => true]);
?>
<div class="card" style="padding:12px">
  <input placeholder="Rechercher un nom, un numéro, un poste…" data-filter>
  <div class="seg"><?php foreach ($tabs as $k => $l): ?><a href="?f=<?= urlencode($k) ?>" class="<?= $filtre === $k ? 'on' : '' ?>"><?= e($l) ?></a><?php endforeach; ?></div>
</div>
<div class="card flush">
  <h2>Liste <span class="hs">Chiffres de <?= e(mb_strtolower(mois_label($mois))) ?></span></h2>
  <?php if (!$people): ?><div class="empty">Personne dans cette liste.</div><?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Personne</th><th class="hide-sm">Téléphone</th><th class="r">Présents</th><th class="r">Retards</th><th class="r">Heures</th><th class="r hide-sm">Arrivée moy.</th></tr></thead>
    <tbody>
    <?php foreach ($people as $p): $r = resume_mois($p, $fm[(int)$p['id']] ?? [], $mois); $url = 'dg-personne.php?id=' . (int)$p['id']; ?>
      <tr data-href="<?= e($url) ?>" data-search="<?= e(mb_strtolower(nom_complet($p) . ' ' . $p['telephone'] . ' ' . $p['poste'])) ?>">
        <td><a class="who" href="<?= e($url) ?>"><span class="avatar"><?= e(initiales($p)) ?></span><span><?= e(nom_complet($p)) ?><small><?= e($p['statut']) ?><?= $p['poste'] ? ' · ' . e($p['poste']) : '' ?></small></span></a></td>
        <td class="hide-sm"><?= e($p['telephone']) ?></td>
        <td class="r"><b><?= $r['presents'] ?></b><?= $r['absences'] ? ' <span class="late">' . $r['absences'] . ' abs.</span>' : '' ?></td>
        <td class="r"><?= $r['retards'] ? '<span class="t bad">' . $r['retards'] . '</span>' : '<span class="t none">0</span>' ?></td>
        <td class="r"><b><?= e(fmt_duree($r['minutes'])) ?></b></td>
        <td class="r hide-sm"><?= e(fmt_hm_min($r['arrivee_moy'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<?php page_footer();
