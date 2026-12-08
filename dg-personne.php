<?php
require __DIR__ . '/inc/bootstrap.php';
$dg = require_dg();

$id = (int)($_GET['id'] ?? 0);
$p = user_by_id($id);
if (!$p || $p['role'] !== 'membre') { flash('err', 'Personne introuvable.'); redirect('dg-personnel.php'); }

if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'update') {
        $statut = in_array($_POST['statut'] ?? '', ['Stagiaire', 'Employé'], true) ? $_POST['statut'] : $p['statut'];
        $debut = $_POST['date_debut'] ?? '';
        user_update($id, ['statut' => $statut, 'poste' => clip($_POST['poste'] ?? '', 120), 'date_debut' => valid_date($debut) ? $debut : null]);
        flash('ok', 'Informations enregistrées.');
    } elseif ($action === 'toggle') {
        user_update($id, ['actif' => empty($p['actif']) ? 1 : 0, 'remember' => []]);
        flash('ok', empty($p['actif']) ? 'Compte réactivé.' : 'Compte désactivé : la personne ne peut plus se connecter.');
    } elseif ($action === 'reset') {
        $new = random_password(8);
        user_update($id, ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'remember' => []]);
        flash('pw', 'Nouveau mot de passe de ' . $p['prenom'] . ' : ' . $new . ' — communiquez-le-lui (il pourra le changer dans son profil).');
    } elseif ($action === 'delete') {
        supprimer_fiches_de($id);
        user_delete($id);
        flash('ok', nom_complet($p) . ' a été supprimé(e).');
        redirect('dg-personnel.php');
    }
    redirect('dg-personne.php?id=' . $id . (valid_mois($_GET['m'] ?? '') ? '&m=' . $_GET['m'] : ''));
}

$mois = $_GET['m'] ?? date('Y-m');
if (!valid_mois($mois) || $mois > date('Y-m')) $mois = date('Y-m');
$fiches = fiches_mois($mois)[$id] ?? [];
$r = resume_mois($p, $fiches, $mois);
$s = stats_personne($id);
$base = 'dg-personne.php?id=' . $id . '&m=';
$export = 'dg-export.php?du=' . $mois . '-01&au=' . min(date('Y-m-t', strtotime($mois . '-01')), today()) . '&u=' . $id;

page_header(nom_complet($p), ['sub' => $p['statut'] . ($p['poste'] ? ' · ' . $p['poste'] : ''), 'back' => 'dg-personnel.php', 'active' => 'personnel', 'wide' => true,
    'actions' => '<a class="btn sm accent" href="dg-fiche.php?u=' . $id . '&d=' . e(today()) . '">Fiche du jour</a>']);
?>
<?php if (empty($p['actif'])): ?><div class="flash err">Compte désactivé : cette personne ne peut plus se connecter.</div><?php endif; ?>

<div class="toolbar">
  <?= nav_periode(mois_label($mois), $base . mois_decale($mois, -1), $mois < date('Y-m') ? $base . mois_decale($mois, 1) : null, $mois !== date('Y-m') ? $base . date('Y-m') : null) ?>
  <span class="sp"></span>
  <a class="btn sm ghost" href="<?= e($export) ?>"><?= icon('dl') ?>Exporter (Excel)</a>
</div>

<?= stats_mois($r) ?>

<div class="grid2" style="grid-template-columns:minmax(0,1fr)">
<div class="card flush">
  <h2>Feuille d'heures · <?= e(mois_label($mois)) ?> <span class="hs"><?= $r['envoyees'] ?> fiche<?= $r['envoyees'] > 1 ? 's' : '' ?> envoyée<?= $r['envoyees'] > 1 ? 's' : '' ?><?= $r['sans_depart'] ? ' · ' . $r['sans_depart'] . ' départ' . ($r['sans_depart'] > 1 ? 's' : '') . ' non pointé' . ($r['sans_depart'] > 1 ? 's' : '') : '' ?></span></h2>
  <?= tableau_mois($p, $mois, $fiches, fn($d) => 'dg-fiche.php?u=' . $id . '&d=' . $d) ?>
</div>
</div>

<div class="grid2">
<div class="card">
  <h2>Coordonnées</h2>
  <dl class="kv">
    <dt>Téléphone</dt><dd><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $p['telephone'])) ?>"><?= e($p['telephone']) ?></a></dd>
    <dt>Début</dt><dd><?= $p['date_debut'] ? e(fmt_date($p['date_debut'], true)) : 'Inscrit(e) le ' . e(fmt_dt($p['created_at'])) ?></dd>
    <dt>Connexion</dt><dd><?= $p['last_login'] ? e(fmt_dt($p['last_login'])) : 'jamais' ?></dd>
    <dt>Depuis le début</dt><dd><?= $s['jours'] ?> jours pointés · <?= $s['retards'] ?> retards</dd>
    <dt>Observations</dt><dd><span style="color:var(--ok)">+<?= $s['pos'] ?></span> · <span style="color:var(--bad)">−<?= $s['neg'] ?></span></dd>
  </dl>
</div>

<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="update">
  <h2>Informations</h2>
  <div class="row">
    <div><label for="statut" style="margin-top:0">Statut</label><?= statut_select('statut', $p['statut']) ?></div>
    <div><label for="date_debut" style="margin-top:0">Date de début</label><input id="date_debut" name="date_debut" type="date" value="<?= e($p['date_debut']) ?>"></div>
  </div>
  <label for="poste">Poste / service</label><input id="poste" name="poste" value="<?= e($p['poste']) ?>">
  <button class="btn" type="submit">Enregistrer</button>
</form>

<div class="card span2">
  <h2>Accès</h2>
  <div class="btns">
    <form method="post" style="flex:1"><?= csrf_field() ?><input type="hidden" name="action" value="reset">
      <button class="btn ghost" style="margin-top:0" type="submit" data-confirm="Générer un nouveau mot de passe pour <?= e($p['prenom']) ?> ? L'ancien ne fonctionnera plus.">Réinitialiser le mot de passe</button></form>
    <form method="post" style="flex:1"><?= csrf_field() ?><input type="hidden" name="action" value="toggle">
      <button class="btn ghost" style="margin-top:0" type="submit" data-confirm="<?= empty($p['actif']) ? 'Réactiver ce compte ?' : 'Désactiver ce compte ? La personne ne pourra plus se connecter.' ?>"><?= empty($p['actif']) ? 'Réactiver le compte' : 'Désactiver le compte' ?></button></form>
    <form method="post" style="flex:1"><?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <button class="btn danger" style="margin-top:0" type="submit" data-confirm="Supprimer définitivement <?= e(nom_complet($p)) ?> avec toutes ses fiches et observations ? Cette action est irréversible.">Supprimer définitivement</button></form>
  </div>
</div>
</div>
<?php page_footer();
