<?php
require __DIR__ . '/inc/bootstrap.php';
if ($u = current_user()) redirect(home_url($u));

$ident = '';
$error = '';

if (is_post()) {
    check_csrf();
    $ident = clip($_POST['ident'] ?? '', 40);
    $pw = (string)($_POST['password'] ?? '');
    $key = tel_key($ident);
    $ip = substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);

    /* Anti-force brute : 8 essais ratés en 15 minutes maximum */
    $tries = store_update('attempts', function (array &$d) use ($key, $ip) {
        $d = array_values(array_filter($d, fn($a) => $a['t'] > time() - 900));
        return count(array_filter($d, fn($a) => $a['k'] === $key || $a['ip'] === $ip));
    });

    if ($tries >= 8) {
        $error = "Trop d'essais. Réessayez dans 15 minutes.";
    } else {
        $u = user_by_key($key);
        if ($u && password_verify($pw, $u['password_hash'])) {
            if (empty($u['actif'])) {
                $error = 'Votre compte a été désactivé. Contactez la direction.';
            } else {
                store_update('attempts', function (array &$d) use ($key) { $d = array_values(array_filter($d, fn($a) => $a['k'] !== $key)); });
                login_user($u, !empty($_POST['remember']));
                $next = $_SESSION['after_login'] ?? '';
                unset($_SESSION['after_login']);
                redirect($next === 'p.php' && $u['role'] === 'membre' ? 'p.php' : home_url($u));
            }
        } else {
            store_update('attempts', function (array &$d) use ($key, $ip) { $d[] = ['k' => $key, 'ip' => $ip, 't' => time()]; });
            $error = 'Téléphone ou mot de passe incorrect.';
        }
    }
}

page_header('Connexion', ['back' => 'index.php']);
if ($error) echo '<div class="flash err">' . e($error) . '</div>';
?>
<form class="card" method="post">
  <?= csrf_field() ?>
  <label for="ident">Numéro de téléphone (ou identifiant)</label>
  <input id="ident" name="ident" value="<?= e($ident) ?>" placeholder="01 XX XX XX XX" required autocomplete="username" autofocus>
  <label for="password">Mot de passe</label>
  <input id="password" name="password" type="password" required autocomplete="current-password">
  <label class="check" style="margin-top:14px;display:flex;gap:10px;align-items:center;color:var(--ink);font-weight:500;font-size:15px">
    <input type="checkbox" name="remember" value="1" checked style="width:20px;height:20px"> Rester connecté(e) 30 jours sur ce téléphone</label>
  <button class="btn accent" type="submit">Se connecter</button>
  <a class="btn ghost" href="inscription.php">Pas encore de compte ? S'inscrire</a>
</form>
<p class="muted" style="text-align:center">Mot de passe oublié ? Demandez au DG de le réinitialiser.</p>
<?php page_footer();
