<?php
require __DIR__ . '/inc/bootstrap.php';
$dg = require_dg();

$uid = (int)($_GET['u'] ?? 0);
$jour = $_GET['d'] ?? today();
if (!valid_date($jour) || $jour > today()) $jour = today();
$p = user_by_id($uid);
if (!$p || $p['role'] !== 'membre') { flash('err', 'Personne introuvable.'); redirect('dg.php'); }
$self = 'dg-fiche.php?u=' . $uid . '&d=' . $jour;

if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'heures') {
        $a = trim($_POST['arrivee'] ?? '');
        $d = trim($_POST['depart'] ?? '');
        if (($a !== '' && !valid_time($a)) || ($d !== '' && !valid_time($d))) flash('err', 'Heure invalide.');
        elseif ($a !== '' && $d !== '' && $d < $a) flash('err', "L'heure de départ doit être après l'arrivée.");
        else {
            fiche_update($uid, $jour, function (array &$f) use ($a, $d) {
                $f['arrivee'] = $a !== '' ? $a . ':00' : null;
                $f['depart'] = $d !== '' ? $d . ':00' : null;
                $f['heures_modifiees'] = 1;
                return true;
            });
            flash('ok', 'Heures corrigées.');
        }
    } elseif ($action === 'rouvrir') {
        $motif = clip($_POST['motif'] ?? '', 500);
        $ok = fiche_update($uid, $jour, function (array &$f) use ($motif) {
            if ($f['statut'] !== 'envoyee') return false;
            $f['statut'] = 'rouverte'; $f['rouverte_at'] = now(); $f['rouverte_motif'] = $motif ?: null;
            return true;
        });
        flash($ok ? 'ok' : 'err', $ok ? 'Fiche rouverte : ' . $p['prenom'] . ' peut la corriger puis la renvoyer.' : 'Seule une fiche envoyée peut être rouverte.');
    } elseif ($action === 'obs_add') {
        $type = ($_POST['type'] ?? '') === 'negative' ? 'negative' : 'positive';
        $txt = clip($_POST['contenu'] ?? '', 2000);
        if ($txt === '') flash('err', "Écrivez l'observation.");
        else {
            fiche_update($uid, $jour, function (array &$f) use ($type, $txt) {
                $f['observations'][] = ['id' => bin2hex(random_bytes(6)), 'type' => $type, 'contenu' => $txt, 'created_at' => now()];
                return true;
            });
            flash('ok', 'Observation ajoutée. ' . $p['prenom'] . ' pourra la voir.');
        }
    } elseif ($action === 'obs_del') {
        $oid = (string)($_POST['oid'] ?? '');
        fiche_update($uid, $jour, function (array &$f) use ($oid) {
            $f['observations'] = array_values(array_filter($f['observations'] ?? [], fn($o) => $o['id'] !== $oid));
            return true;
        });
        flash('ok', 'Observation supprimée.');
    }
    redirect($self);
}

$f = get_fiche($uid, $jour);
$nonLues = array_filter($f['obs_membre'] ?? [], fn($o) => empty($o['lue_at']));
if ($f && (($f['statut'] === 'envoyee' && !$f['vue_dg_at']) || $nonLues)) {
    fiche_update($uid, $jour, function (array &$x) {
        if ($x['statut'] === 'envoyee' && !$x['vue_dg_at']) $x['vue_dg_at'] = now();
        foreach ($x['obs_membre'] ?? [] as $i => $o) if (empty($o['lue_at'])) $x['obs_membre'][$i]['lue_at'] = now();
        return true;
    });
}
$obsMembre = $f['obs_membre'] ?? [];
$obs = array_reverse($f['observations'] ?? []);
$prev = date('Y-m-d', strtotime($jour . ' -1 day'));
$next = date('Y-m-d', strtotime($jour . ' +1 day'));
$base = 'dg-fiche.php?u=' . $uid . '&d=';
$abs = est_absence($p, $jour, $f);

page_header(nom_complet($p), ['sub' => fmt_date($jour, true), 'back' => 'dg-personne.php?id=' . $uid . '&m=' . substr($jour, 0, 7), 'active' => 'personnel', 'wide' => true]);
?>
<div class="toolbar">
  <div class="datenav">
    <a class="arr" href="<?= e($base . $prev) ?>" aria-label="Jour précédent">‹</a>
    <form method="get"><input type="hidden" name="u" value="<?= $uid ?>"><input type="date" name="d" value="<?= e($jour) ?>" max="<?= e(today()) ?>" onchange="this.form.submit()" aria-label="Choisir une date"></form>
    <?php if ($jour < today()): ?><a class="arr" href="<?= e($base . $next) ?>" aria-label="Jour suivant">›</a><?php else: ?><span class="arr off">›</span><?php endif; ?>
  </div>
  <?php if ($jour !== today()): ?><a class="btn sm ghost" href="<?= e($base . today()) ?>">Aujourd'hui</a><?php endif; ?>
  <span class="sp"></span>
  <a class="btn sm ghost" href="dg-personne.php?id=<?= $uid ?>&m=<?= e(substr($jour, 0, 7)) ?>"><?= icon('cal') ?>Feuille d'heures du mois</a>
</div>

<div class="card">
  <div class="card-head"><h2>Pointage</h2>
    <?php if (!empty($f['arrivee'])): ?><span class="badge <?= is_late($f['arrivee']) ? 'bad' : 'ok' ?>"><?= is_late($f['arrivee']) ? 'En retard · ' . e(fmt_retard(retard_min($f['arrivee']))) : "À l'heure" ?></span>
    <?php elseif ($abs): ?><span class="badge bad">Absent</span><?php endif; ?></div>
  <div class="hours3">
    <div><span>Arrivée</span><div class="time <?= empty($f['arrivee']) ? 'none' : '' ?>"><?= e(hm($f['arrivee'] ?? null) ?: '--:--') ?></div></div>
    <div><span>Départ</span><div class="time <?= empty($f['depart']) ? 'none' : '' ?>"><?= e(hm($f['depart'] ?? null) ?: '--:--') ?></div><?= !empty($f['arrivee']) && empty($f['depart']) ? cell_depart($f, $jour) : '' ?></div>
    <div><span>Durée</span><div class="time <?= duree_min($f) === null ? 'none' : '' ?>"><?= e(duree_min($f) === null ? '—' : fmt_duree(duree_min($f))) ?></div></div>
  </div>
  <p class="muted" style="margin-bottom:0"><?php
    if (!empty($f['heures_modifiees'])) echo 'Heures corrigées par le DG.';
    elseif (!empty($f['arrivee'])) echo (($f['mode'] ?? '') === 'affiche' ? "Pointé avec l'affiche QR" : 'Pointé avec la borne QR') . (isset($f['distance']) && $f['distance'] !== null ? ' · à ' . (int)$f['distance'] . ' m du bureau' : '') . '. Heure attendue : ' . e(heure_limite()) . '.';
    else echo 'Aucun pointage ce jour.';
  ?></p>
  <form method="post" style="margin-top:10px">
    <?= csrf_field() ?><input type="hidden" name="action" value="heures">
    <details><summary>Corriger les heures</summary>
      <div class="row">
        <div><label>Arrivée</label><input type="time" name="arrivee" value="<?= e(hm($f['arrivee'] ?? null)) ?>"></div>
        <div><label>Départ</label><input type="time" name="depart" value="<?= e(hm($f['depart'] ?? null)) ?>"></div>
      </div>
      <button class="btn ghost" type="submit">Enregistrer la correction</button>
    </details>
  </form>
</div>

<div class="grid2">
<div class="card">
  <div class="card-head"><h2>Compte rendu</h2><?= status_badge($f) ?></div>
  <?php if (!a_compte_rendu($f) && (!$f || $f['statut'] !== 'envoyee')): ?>
    <div class="empty" style="padding:12px">Aucun compte rendu pour l'instant.</div>
  <?php else: ?>
    <?php if ($f['statut'] === 'envoyee'): ?><div class="lock">🔒<div>Envoyée le <?= e(fmt_dt($f['envoyee_at'])) ?>.</div></div>
    <?php elseif ($f['statut'] === 'rouverte'): ?><div class="lock warn">↩️<div>Rouverte le <?= e(fmt_dt($f['rouverte_at'])) ?><?= $f['rouverte_motif'] ? ' — ' . e($f['rouverte_motif']) : '' ?>. En attente de correction.</div></div>
    <?php else: ?><div class="lock">✏️<div>Brouillon : pas encore envoyé par <?= e($p['prenom']) ?>.</div></div><?php endif; ?>
    <label>Ce qu'il/elle a compris de la journée</label><div class="text-block ro"><?= e($f['compris']) ?: '<span class="muted">—</span>' ?></div>
    <label>Réalisations</label><div class="text-block ro"><?= e($f['realisations']) ?: '<span class="muted">—</span>' ?></div>
    <label>Remarques / difficultés</label><div class="text-block ro"><?= e($f['remarques']) ?: '<span class="muted">—</span>' ?></div>
  <?php endif; ?>
  <?php if ($f && $f['statut'] === 'envoyee'): ?>
    <form method="post" style="margin-top:14px">
      <?= csrf_field() ?><input type="hidden" name="action" value="rouvrir">
      <details><summary>Rouvrir la fiche pour correction</summary>
        <label for="motif">Motif (visible par <?= e($p['prenom']) ?>)</label>
        <textarea id="motif" name="motif" style="min-height:70px" placeholder="Ex : précise davantage tes réalisations"></textarea>
        <button class="btn ghost" type="submit" data-confirm="Rouvrir cette fiche ? <?= e($p['prenom']) ?> pourra la modifier puis la renvoyer.">Rouvrir la fiche</button>
      </details>
    </form>
  <?php endif; ?>
</div>

<div>
<div class="card">
  <div class="card-head"><h2>Observations de <?= e($p['prenom']) ?></h2><?php if ($obsMembre): ?><span class="badge info"><?= count($obsMembre) ?></span><?php endif; ?></div>
  <?php if (!$obsMembre): ?><div class="empty" style="padding:12px">Aucune observation envoyée ce jour.</div><?php endif; ?>
  <?php foreach ($obsMembre as $o): ?>
    <div class="obs membre">
      <div class="grow"><div class="text-block"><?= e($o['contenu']) ?></div>
        <small><?= e(fmt_dt($o['created_at'])) ?><?= empty($o['lue_at']) ? ' · <b>nouvelle</b>' : '' ?></small></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <h2>Observations du DG</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="obs_add">
    <div class="pills">
      <label><input type="radio" name="type" value="positive" checked><span class="pos">👍 Positive</span></label>
      <label><input type="radio" name="type" value="negative"><span class="neg">👎 Négative</span></label>
    </div>
    <textarea name="contenu" style="margin-top:10px;min-height:80px" placeholder="Ex : très bonne initiative sur le tournage, ponctuel…" required></textarea>
    <button class="btn accent" type="submit">Ajouter l'observation</button>
  </form>
  <p class="muted" style="margin-bottom:0">Visibles par <?= e($p['prenom']) ?> dans sa fiche.</p>
  <?php foreach ($obs as $o): ?>
    <div class="obs <?= e($o['type']) ?>">
      <div class="grow"><div class="text-block"><?= e($o['contenu']) ?></div><small><?= e(fmt_dt($o['created_at'])) ?></small></div>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="obs_del"><input type="hidden" name="oid" value="<?= e($o['id']) ?>">
        <button class="x" type="submit" aria-label="Supprimer" data-confirm="Supprimer cette observation ?">×</button></form>
    </div>
  <?php endforeach; ?>
</div>
</div>
</div>
<?php page_footer();
