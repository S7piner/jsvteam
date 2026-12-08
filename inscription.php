<?php
require __DIR__ . '/inc/bootstrap.php';
if ($u = current_user()) redirect(home_url($u));

$v = ['nom' => '', 'prenom' => '', 'telephone' => '', 'statut' => 'Stagiaire', 'poste' => '', 'date_debut' => today()];
$errors = [];

if (is_post()) {
    check_csrf();
    foreach ($v as $k => $_) $v[$k] = clip($_POST[$k] ?? '', 120);
    $pw = (string)($_POST['password'] ?? '');
    $key = tel_key($v['telephone']);

    if ($v['nom'] === '' || $v['prenom'] === '') $errors[] = 'Le nom et le prénom sont obligatoires.';
    if (strlen($key) < 8 || $key === 'dg') $errors[] = 'Numéro de téléphone invalide.';
    elseif (user_by_key($key)) $errors[] = 'Un compte existe déjà avec ce numéro. Connectez-vous.';
    if (!in_array($v['statut'], ['Stagiaire', 'Employé'], true)) $errors[] = 'Statut invalide.';
    if ($v['date_debut'] !== '' && !valid_date($v['date_debut'])) $errors[] = 'Date de début invalide.';
    if (mb_strlen($pw) < 6) $errors[] = 'Le mot de passe doit faire au moins 6 caractères.';
    elseif ($pw !== ($_POST['password2'] ?? '')) $errors[] = 'Les deux mots de passe ne correspondent pas.';

    if (!$errors) {
        $u = user_create(['nom' => mb_strtoupper($v['nom']), 'prenom' => $v['prenom'], 'telephone' => $v['telephone'], 'tel_key' => $key,
            'role' => 'membre', 'statut' => $v['statut'], 'poste' => $v['poste'], 'date_debut' => $v['date_debut'] ?: null,
            'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'actif' => 1, 'created_at' => now(), 'last_login' => null, 'remember' => []]);
        login_user($u, true);
        flash('ok', 'Bienvenue ' . $v['prenom'] . ' ! Votre compte est créé. Scannez le code QR à l\'entrée pour pointer.');
        $next = $_SESSION['after_login'] ?? 'journee.php';
        unset($_SESSION['after_login']);
        redirect($next === 'p.php' ? 'p.php' : 'journee.php');
    }
}

page_header('Créer mon compte', ['sub' => 'Employé / stagiaire', 'back' => 'index.php']);
foreach ($errors as $er) echo '<div class="flash err">' . e($er) . '</div>';
?>
<form class="card" method="post">
  <?= csrf_field() ?>
  <div class="row">
    <div><label for="nom">Nom</label><input id="nom" name="nom" value="<?= e($v['nom']) ?>" required autocomplete="family-name"></div>
    <div><label for="prenom">Prénom(s)</label><input id="prenom" name="prenom" value="<?= e($v['prenom']) ?>" required autocomplete="given-name"></div>
  </div>
  <label for="telephone">Téléphone</label>
  <input id="telephone" name="telephone" type="tel" inputmode="tel" value="<?= e($v['telephone']) ?>" placeholder="01 XX XX XX XX" required autocomplete="tel">
  <label for="statut">Statut</label><?= statut_select('statut', $v['statut']) ?>
  <label for="poste">Poste / service</label>
  <input id="poste" name="poste" value="<?= e($v['poste']) ?>" placeholder="Ex : Montage vidéo, Communication…">
  <label for="date_debut">Date de début</label>
  <input id="date_debut" name="date_debut" type="date" value="<?= e($v['date_debut']) ?>">
  <label for="password">Mot de passe (6 caractères minimum)</label>
  <input id="password" name="password" type="password" required minlength="6" autocomplete="new-password">
  <label for="password2">Confirmer le mot de passe</label>
  <input id="password2" name="password2" type="password" required minlength="6" autocomplete="new-password">
  <button class="btn accent" type="submit">Créer mon compte</button>
  <a class="btn ghost" href="connexion.php">J'ai déjà un compte</a>
</form>
<?php page_footer();
