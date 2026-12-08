<?php
require __DIR__ . '/inc/bootstrap.php';
$dg = require_dg();

if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'entreprise') {
        $h = trim($_POST['heure_limite'] ?? '');
        $vals = ['entreprise' => clip($_POST['entreprise'] ?? '', 100) ?: 'JSV COMMUNICATION'];
        if (valid_time($h)) $vals['heure_limite'] = $h;
        $jt = array_values(array_intersect(array_map('intval', (array)($_POST['jours'] ?? [])), [1, 2, 3, 4, 5, 6, 7]));
        sort($jt);
        $vals['jours_travail'] = implode(',', $jt);
        set_settings($vals);
        user_update((int)$dg['id'], ['nom' => mb_strtoupper(clip($_POST['nom'] ?? '', 100)) ?: $dg['nom'], 'prenom' => clip($_POST['prenom'] ?? '', 100) ?: $dg['prenom']]);
        flash('ok', 'Réglages enregistrés.');
    } elseif ($action === 'password') {
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['old'] ?? ''), $dg['password_hash'])) flash('err', 'Mot de passe actuel incorrect.');
        elseif (mb_strlen($new) < 8) flash('err', 'Le nouveau mot de passe doit faire au moins 8 caractères.');
        elseif ($new !== ($_POST['new2'] ?? '')) flash('err', 'Les deux mots de passe ne correspondent pas.');
        else { user_update((int)$dg['id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]); flash('ok', 'Mot de passe changé.'); }
    }
    redirect('dg-reglages.php');
}

page_header('Réglages', ['active' => 'reglages', 'wide' => true]);
?>
<div class="grid2">
<form class="card" method="get" action="dg-export.php">
  <h2>Export Excel</h2>
  <div class="row">
    <div><label for="du">Du</label><input id="du" type="date" name="du" value="<?= e(date('Y-m-01')) ?>"></div>
    <div><label for="au">Au</label><input id="au" type="date" name="au" value="<?= e(today()) ?>"></div>
  </div>
  <button class="btn accent" type="submit"><?= icon('dl') ?>Télécharger (CSV pour Excel)</button>
</form>

<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="entreprise">
  <h2>Entreprise</h2>
  <label for="entreprise">Nom de l'entreprise</label><input id="entreprise" name="entreprise" value="<?= e(setting('entreprise', 'JSV COMMUNICATION')) ?>">
  <label for="heure_limite">Heure d'arrivée attendue (au-delà = retard)</label><input id="heure_limite" name="heure_limite" type="time" value="<?= e(heure_limite()) ?>">
  <label>Jours de travail (un jour coché sans pointage compte comme absence)</label>
  <div class="days"><?php foreach ([1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'] as $n => $l): ?>
    <label><input type="checkbox" name="jours[]" value="<?= $n ?>" <?= in_array($n, jours_travail(), true) ? 'checked' : '' ?>><span><?= $l ?></span></label>
  <?php endforeach; ?></div>
  <div class="row">
    <div><label for="nom">Nom du DG</label><input id="nom" name="nom" value="<?= e($dg['nom']) ?>"></div>
    <div><label for="prenom">Prénom du DG</label><input id="prenom" name="prenom" value="<?= e($dg['prenom']) ?>"></div>
  </div>
  <button class="btn" type="submit">Enregistrer</button>
</form>

<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="password">
  <h2>Mot de passe du DG</h2>
  <p class="muted" style="margin-top:0">Identifiant de connexion : <b>dg</b></p>
  <label for="old">Mot de passe actuel</label><input id="old" name="old" type="password" required autocomplete="current-password">
  <label for="new">Nouveau mot de passe (8 caractères minimum)</label><input id="new" name="new" type="password" required minlength="8" autocomplete="new-password">
  <label for="new2">Confirmer</label><input id="new2" name="new2" type="password" required minlength="8" autocomplete="new-password">
  <button class="btn" type="submit">Changer le mot de passe</button>
</form>

<div class="card">
  <h2>Sauvegarde</h2>
  <p class="muted" style="margin-top:0">Toutes les données sont dans le dossier <b>data/</b> de l'hébergement. Téléchargez ce dossier de temps en temps (gestionnaire de fichiers) pour en garder une copie, ou faites un export Excel chaque mois.</p>
</div>

</div>
<form method="post" action="deconnexion.php"><?= csrf_field() ?><button class="btn ghost" type="submit">Se déconnecter</button></form>
<?php page_footer();
