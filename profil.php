<?php
require __DIR__ . '/inc/bootstrap.php';
$u = require_membre();

if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'profil') {
        $nom = clip($_POST['nom'] ?? '', 100);
        $prenom = clip($_POST['prenom'] ?? '', 100);
        $tel = clip($_POST['telephone'] ?? '', 30);
        $key = tel_key($tel);
        $dup = user_by_key($key);
        if ($nom === '' || $prenom === '') flash('err', 'Le nom et le prénom sont obligatoires.');
        elseif (strlen($key) < 8 || $key === 'dg') flash('err', 'Numéro de téléphone invalide.');
        elseif ($dup && (int)$dup['id'] !== (int)$u['id']) flash('err', 'Ce numéro est déjà utilisé par un autre compte.');
        else {
            user_update((int)$u['id'], ['nom' => mb_strtoupper($nom), 'prenom' => $prenom, 'telephone' => $tel, 'tel_key' => $key, 'poste' => clip($_POST['poste'] ?? '', 120)]);
            flash('ok', 'Profil enregistré.');
        }
    } elseif ($action === 'password') {
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['old'] ?? ''), $u['password_hash'])) flash('err', 'Mot de passe actuel incorrect.');
        elseif (mb_strlen($new) < 6) flash('err', 'Le nouveau mot de passe doit faire au moins 6 caractères.');
        else { user_update((int)$u['id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]); flash('ok', 'Mot de passe changé.'); }
    }
    redirect('profil.php');
}

page_header('Mon profil', ['sub' => $u['statut'] . ($u['poste'] ? ' · ' . $u['poste'] : ''), 'active' => 'profil', 'wide' => true]);
?>
<div class="grid2">
<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="profil">
  <h2>Mes informations</h2>
  <div class="row">
    <div><label for="nom">Nom</label><input id="nom" name="nom" value="<?= e($u['nom']) ?>" required></div>
    <div><label for="prenom">Prénom(s)</label><input id="prenom" name="prenom" value="<?= e($u['prenom']) ?>" required></div>
  </div>
  <label for="telephone">Téléphone (sert à la connexion)</label>
  <input id="telephone" name="telephone" type="tel" value="<?= e($u['telephone']) ?>" required>
  <label for="poste">Poste / service</label>
  <input id="poste" name="poste" value="<?= e($u['poste']) ?>">
  <p class="muted">Statut : <b><?= e($u['statut']) ?></b><?= $u['date_debut'] ? ' · depuis le ' . e(fmt_date($u['date_debut'], true)) : '' ?> (modifiable par le DG).</p>
  <button class="btn" type="submit">Enregistrer</button>
</form>

<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="password">
  <h2>Mot de passe</h2>
  <label for="old">Mot de passe actuel</label><input id="old" name="old" type="password" required autocomplete="current-password">
  <label for="new">Nouveau mot de passe</label><input id="new" name="new" type="password" required minlength="6" autocomplete="new-password">
  <button class="btn" type="submit">Changer le mot de passe</button>
</form>

</div>
<form method="post" action="deconnexion.php"><?= csrf_field() ?><button class="btn ghost" type="submit">Se déconnecter</button></form>
<?php page_footer();
