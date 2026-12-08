<?php
require __DIR__ . '/inc/bootstrap.php';
$u = require_membre();
$uid = (int)$u['id'];

$jour = $_GET['date'] ?? today();
if (!valid_date($jour) || $jour > today()) $jour = today();
$isToday = $jour === today();
$self = 'journee.php' . ($isToday ? '' : '?date=' . $jour);

/* ---------- Enregistrer / envoyer le compte rendu ---------- */
if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['enregistrer', 'envoyer'], true)) {
        $c = clip($_POST['compris'] ?? '');
        $r = clip($_POST['realisations'] ?? '');
        $m = clip($_POST['remarques'] ?? '');
        $res = fiche_update($uid, $jour, function (array &$f) use ($action, $c, $r, $m, $isToday) {
            if (!fiche_editable($f)) return 'verrouillee';
            $f['compris'] = $c; $f['realisations'] = $r; $f['remarques'] = $m;
            if ($action === 'enregistrer') return 'brouillon';
            if ($c === '' && $r === '') return 'vide';
            if ($isToday && !$f['arrivee']) return 'sans_arrivee';
            if ($isToday && !$f['depart']) $f['depart'] = date('H:i:s');
            $f['statut'] = 'envoyee';
            $f['envoyee_at'] = now();
            $f['vue_dg_at'] = null;
            return 'envoyee';
        });
        $msgs = [
            'verrouillee'  => ['err', 'Cette fiche est déjà envoyée au DG : elle ne peut plus être modifiée.'],
            'brouillon'    => ['ok', 'Brouillon enregistré. Pensez à envoyer votre fiche en fin de journée.'],
            'vide'         => ['err', "Remplissez au moins vos réalisations ou ce que vous avez compris avant d'envoyer."],
            'sans_arrivee' => ['err', "Scannez d'abord le code QR de l'entrée pour pointer votre arrivée."],
            'envoyee'      => ['ok', 'Fiche envoyée au DG. Elle est maintenant verrouillée.'],
        ];
        flash(...$msgs[$res]);
    } elseif ($action === 'obs_envoyer') {
        /* Observations au DG : on peut en envoyer autant qu'on veut, même après l'envoi de la fiche */
        $txt = clip($_POST['observation'] ?? '', 2000);
        if ($txt === '') flash('err', "Écrivez votre observation avant de l'envoyer.");
        else {
            fiche_update($uid, $jour, function (array &$f) use ($txt) {
                $f['obs_membre'][] = ['id' => bin2hex(random_bytes(6)), 'contenu' => $txt, 'created_at' => now(), 'lue_at' => null];
                return true;
            });
            flash('ok', 'Observation envoyée au DG. Vous pouvez en envoyer une autre.');
        }
    } elseif ($action === 'obs_retirer') {
        /* Retirer une de ses observations tant que le DG ne l'a pas lue */
        $oid = (string)($_POST['oid'] ?? '');
        $ok = fiche_update($uid, $jour, function (array &$f) use ($oid) {
            $avant = count($f['obs_membre'] ?? []);
            $f['obs_membre'] = array_values(array_filter($f['obs_membre'] ?? [], fn($o) => $o['id'] !== $oid || !empty($o['lue_at'])));
            return count($f['obs_membre']) < $avant;
        });
        flash($ok ? 'ok' : 'err', $ok ? 'Observation retirée.' : 'Cette observation a déjà été lue par le DG.');
    }
    redirect($self);
}

/* ---------- Affichage ---------- */
$f = get_fiche($uid, $jour);
$obs = $f['observations'] ?? [];
$editable = fiche_editable($f);
$title = $isToday ? 'Bonjour ' . $u['prenom'] . ' 👋' : fmt_date($jour, true);
page_header($title, ['sub' => $isToday ? fmt_date($jour, true) : 'Ma fiche', 'back' => $isToday ? null : 'historique.php?m=' . substr($jour, 0, 7), 'active' => $isToday ? 'journee' : 'historique', 'wide' => true]);
?>
<div class="card">
  <div class="card-head"><h2>Mes heures<?= $isToday ? " aujourd'hui" : '' ?></h2>
    <?php if (!empty($f['arrivee'])): ?><span class="badge <?= is_late($f['arrivee']) ? 'bad' : 'ok' ?>"><?= is_late($f['arrivee']) ? 'En retard · ' . e(fmt_retard(retard_min($f['arrivee']))) : "À l'heure" ?></span>
    <?php elseif (est_absence($u, $jour, $f)): ?><span class="badge bad">Absent</span><?php endif; ?></div>
  <div class="hours3">
    <div><span>Arrivée</span><div class="time <?= empty($f['arrivee']) ? 'none' : '' ?>"><?= e(hm($f['arrivee'] ?? null) ?: '--:--') ?></div></div>
    <div><span>Départ</span><div class="time <?= empty($f['depart']) ? 'none' : '' ?>"><?= e(hm($f['depart'] ?? null) ?: '--:--') ?></div></div>
    <div><span>Durée</span><div class="time <?= duree_min($f) === null ? 'none' : '' ?>"><?= e(duree_min($f) === null ? '—' : fmt_duree(duree_min($f))) ?></div></div>
  </div>
  <?php if ($isToday && $editable && (empty($f['arrivee']) || empty($f['depart']))): ?>
    <div class="lock" style="margin-top:12px"><?= icon('qr') ?><div><?= empty($f['arrivee'])
        ? "Pour pointer votre <b>arrivée</b>, scannez le code QR affiché à l'entrée puis appuyez sur « Arrivée »."
        : "Pour pointer votre <b>départ</b>, scannez à nouveau le code QR de l'entrée et appuyez sur « Départ » (ou envoyez votre fiche : le départ sera enregistré)." ?></div></div>
  <?php endif; ?>
  <p class="muted" style="margin-bottom:0"><?= !empty($f['heures_modifiees']) ? 'Heures corrigées par le DG. ' : '' ?>Heure d'arrivée attendue : <?= e(heure_limite()) ?>.</p>
</div>

<div class="grid2">
<div class="card">
  <div class="card-head"><h2>Mon compte rendu</h2><?= status_badge($f) ?></div>
  <?php if ($f && $f['statut'] === 'rouverte'): ?>
    <div class="lock warn">↩️<div><b>Fiche rouverte par le DG</b> le <?= e(fmt_dt($f['rouverte_at'])) ?>.<?php if ($f['rouverte_motif']): ?><br>Motif : <?= e($f['rouverte_motif']) ?><?php endif; ?><br>Corrigez-la puis renvoyez-la.</div></div>
  <?php endif; ?>

  <?php if ($editable): ?>
    <form method="post">
      <?= csrf_field() ?>
      <label for="compris">Ce que j'ai compris / appris</label>
      <textarea id="compris" name="compris" placeholder="Ce que j'ai retenu de la journée…"><?= e($f['compris'] ?? '') ?></textarea>
      <label for="realisations">Mes réalisations (tâches faites)</label>
      <textarea id="realisations" name="realisations" placeholder="Ex : montage de la vidéo X, prise de vue…"><?= e($f['realisations'] ?? '') ?></textarea>
      <label for="remarques">Remarques / difficultés</label>
      <textarea id="remarques" name="remarques" placeholder="Facultatif"><?= e($f['remarques'] ?? '') ?></textarea>
      <div class="row">
        <button class="btn ghost" type="submit" name="action" value="enregistrer">Enregistrer</button>
        <button class="btn accent" type="submit" name="action" value="envoyer"
          data-confirm="Envoyer cette fiche au DG ? Après l'envoi, vous ne pourrez plus la modifier.<?= $isToday && !empty($f['arrivee']) && empty($f['depart']) ? ' Votre départ sera enregistré maintenant.' : '' ?>">Envoyer au DG</button>
      </div>
      <p class="muted" style="text-align:center;margin-bottom:0">« Enregistrer » garde un brouillon modifiable. « Envoyer au DG » verrouille la fiche.</p>
    </form>
  <?php else: ?>
    <div class="lock">🔒<div>Envoyée au DG le <?= e(fmt_dt($f['envoyee_at'])) ?>. Elle ne peut plus être modifiée<?= $f['vue_dg_at'] ? ' · <b>lue par le DG</b>' : '' ?>.</div></div>
    <label>Ce que j'ai compris / appris</label><div class="text-block ro"><?= e($f['compris']) ?: '<span class="muted">—</span>' ?></div>
    <label>Mes réalisations</label><div class="text-block ro"><?= e($f['realisations']) ?: '<span class="muted">—</span>' ?></div>
    <label>Remarques / difficultés</label><div class="text-block ro"><?= e($f['remarques']) ?: '<span class="muted">—</span>' ?></div>
  <?php endif; ?>
</div>

<div>
<?php $mesObs = $f['obs_membre'] ?? []; ?>
<div class="card">
  <div class="card-head"><h2>Mes observations au DG</h2><?php if ($mesObs): ?><span class="badge info"><?= count($mesObs) ?> envoyée<?= count($mesObs) > 1 ? 's' : '' ?></span><?php endif; ?></div>
  <?php foreach ($mesObs as $o): ?>
    <div class="obs membre">
      <div class="grow"><div class="text-block"><?= e($o['contenu']) ?></div>
        <small><?= e(fmt_dt($o['created_at'])) ?><?= !empty($o['lue_at']) ? ' · <b>lue par le DG</b>' : '' ?></small></div>
      <?php if (empty($o['lue_at'])): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="obs_retirer"><input type="hidden" name="oid" value="<?= e($o['id']) ?>">
          <button class="x" type="submit" aria-label="Retirer" data-confirm="Retirer cette observation ?">×</button></form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <form method="post" style="margin-top:10px">
    <?= csrf_field() ?><input type="hidden" name="action" value="obs_envoyer">
    <label for="observation"><?= $mesObs ? 'Ajouter une autre observation' : 'Nouvelle observation' ?></label>
    <textarea id="observation" name="observation" style="min-height:80px" placeholder="Une remarque, une difficulté, une information pour le DG…" required></textarea>
    <button class="btn accent" type="submit">Envoyer l'observation</button>
  </form>
  <p class="muted" style="margin-bottom:0">Vous pouvez envoyer autant d'observations que vous voulez, une par une, même après l'envoi de votre fiche.</p>
</div>

<?php if ($obs): ?>
<div class="card">
  <h2>Observations du DG</h2>
  <?php foreach (array_reverse($obs) as $o): ?>
    <div class="obs <?= e($o['type']) ?>"><div class="grow"><div class="text-block"><?= $o['type'] === 'positive' ? '👍 ' : '👎 ' ?><?= e($o['contenu']) ?></div><small><?= e(fmt_dt($o['created_at'])) ?></small></div></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
</div>
</div>
<?php page_footer();
