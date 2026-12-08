<?php
/* =========================================================
   PAGE DE POINTAGE — ouverte en scannant un code QR :
   - l'affiche imprimée (p.php?f=CLÉ), avec vérification GPS si activée
   - ou la borne qui change toutes les 30 s (p.php?t=JETON)
   Après le scan, la personne choisit « Arrivée » ou « Départ »
   ========================================================= */
require __DIR__ . '/inc/bootstrap.php';

/* 1. Vérifie le code scanné, puis le retire de l'adresse */
if (isset($_GET['f']) || isset($_GET['t'])) {
    $fixe = isset($_GET['f']);
    $ok = $fixe ? hash_equals(setting('qr_fixe_key'), (string)$_GET['f']) : qr_valide((string)$_GET['t']);
    if ($ok) {
        $_SESSION['scan_ok'] = time();
        $_SESSION['scan_fixe'] = $fixe ? 1 : 0;
        unset($_SESSION['gps_ok'], $_SESSION['gps_dist'], $_SESSION['gps_err']);
        redirect('p.php');
    }
    page_header('Code non valable', ['sub' => 'Pointage']);
    echo $fixe
        ? '<div class="card big-ok"><div class="ic">🖨️</div><h2>Cette affiche n\'est plus valable</h2><p class="muted">Le DG a créé une nouvelle affiche. Scannez celle qui est actuellement affichée à l\'entrée.</p></div>'
        : '<div class="card big-ok"><div class="ic">⌛</div><h2>Ce code QR a expiré</h2><p class="muted">Le code change toutes les 30 secondes. Scannez à nouveau celui qui est affiché à l\'entrée, directement sur l\'écran.</p></div>';
    page_footer();
    exit;
}

/* 2. Il faut être connecté (le scan reste valable 10 minutes le temps de se connecter) */
$u = current_user();
if (!$u) {
    $_SESSION['after_login'] = 'p.php';
    flash('info', 'Connectez-vous pour enregistrer votre pointage.');
    redirect('connexion.php');
}
if ($u['role'] === 'dg') { flash('info', 'Le compte DG ne pointe pas.'); redirect('dg.php'); }

$uid = (int)$u['id'];
$jour = today();
$scanOk = !empty($_SESSION['scan_ok']) && time() - (int)$_SESSION['scan_ok'] < 600;
$dev = appareil_id();
$action = is_post() ? ($_POST['action'] ?? '') : '';

/* 3. Vérification GPS (seulement pour l'affiche imprimée, si le DG l'a activée) */
$gpsRequis = $scanOk && !empty($_SESSION['scan_fixe']) && gps_configure();
if ($action === 'gps') {
    check_csrf();
    $lat = (float)($_POST['lat'] ?? 0);
    $lng = (float)($_POST['lng'] ?? 0);
    $acc = max(0, (float)($_POST['acc'] ?? 0));
    if (!$gpsRequis) redirect('p.php');
    if ($lat === 0.0 && $lng === 0.0) {
        $_SESSION['gps_err'] = 'Position introuvable. Activez la localisation et réessayez.';
    } else {
        $d = distance_m($lat, $lng, (float)setting('gps_lat'), (float)setting('gps_lng'));
        $tolerance = (float)setting('gps_rayon', '150') + min($acc, 100);
        if ($d <= $tolerance) {
            $_SESSION['gps_ok'] = time();
            $_SESSION['gps_dist'] = (int)round($d);
            unset($_SESSION['gps_err']);
        } else {
            $_SESSION['gps_err'] = 'Vous êtes à environ ' . number_format($d, 0, ',', ' ') . ' m du bureau. Le pointage se fait uniquement sur place.';
        }
    }
    redirect('p.php');
}
$gpsOk = !empty($_SESSION['gps_ok']) && time() - (int)$_SESSION['gps_ok'] < 600;
if ($gpsRequis && !$gpsOk) {
    if (is_post()) redirect('p.php');
    $err = $_SESSION['gps_err'] ?? '';
    page_header('Vérification', ['sub' => 'Pointage', 'active' => 'journee']);
    ?>
    <div class="card big-ok"><div class="ic">📍</div><h2>Vérification de votre position</h2>
      <?php if ($err): ?><div class="flash err" style="margin-top:12px"><?= e($err) ?></div><?php endif; ?>
      <p class="muted" id="gmsg">Autorisez la localisation pour confirmer que vous êtes bien au bureau.</p>
      <form method="post" id="gform">
        <?= csrf_field() ?><input type="hidden" name="action" value="gps">
        <input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng"><input type="hidden" name="acc" id="acc">
        <button class="btn accent" type="button" id="gbtn">Autoriser et vérifier</button>
      </form>
    </div>
    <script>
    (function () {
      var msg = function (t) { document.getElementById('gmsg').textContent = t; };
      function localiser() {
        if (!navigator.geolocation) { msg("La localisation n'est pas disponible sur ce navigateur."); return; }
        msg('Recherche de votre position…');
        navigator.geolocation.getCurrentPosition(function (p) {
          document.getElementById('lat').value = p.coords.latitude;
          document.getElementById('lng').value = p.coords.longitude;
          document.getElementById('acc').value = p.coords.accuracy;
          document.getElementById('gform').submit();
        }, function (e) {
          msg(e.code === 1 ? 'Vous avez refusé la localisation. Autorisez-la dans les réglages du navigateur, puis appuyez sur le bouton.' : 'Position introuvable. Activez le GPS et réessayez.');
        }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
      }
      document.getElementById('gbtn').addEventListener('click', localiser);
      <?php if (!$err): ?>localiser();<?php endif; ?>
    })();
    </script>
    <?php
    page_footer();
    exit;
}
function fin_scan(): void { unset($_SESSION['scan_ok'], $_SESSION['scan_fixe'], $_SESSION['gps_ok'], $_SESSION['gps_dist'], $_SESSION['gps_err']); }

/* 4. La personne a choisi « Arrivée » ou « Départ » après le scan */
if ($action === 'arrivee' || $action === 'depart') {
    check_csrf();
    if (!$scanOk) { flash('err', "Scannez à nouveau le code QR de l'entrée."); redirect('p.php'); }

    if ($action === 'arrivee') {
        /* Un téléphone = une seule personne par jour */
        foreach (fiches_du_jour($jour) as $x) {
            if ((int)$x['user_id'] !== $uid && ($x['appareil'] ?? null) === $dev) {
                $autre = user_by_id((int)$x['user_id']);
                fin_scan();
                flash('err', "Ce téléphone a déjà servi aujourd'hui pour pointer l'arrivée de " . ($autre['prenom'] ?? 'quelqu\'un d\'autre') . '. Chacun doit pointer avec son propre téléphone.');
                redirect('journee.php');
            }
        }
        $mode = !empty($_SESSION['scan_fixe']) ? 'affiche' : 'borne';
        $dist = $_SESSION['gps_dist'] ?? null;
        $res = fiche_update($uid, $jour, function (array &$f) use ($dev, $mode, $dist) {
            if ($f['arrivee']) return 'deja';
            $f['arrivee'] = date('H:i:s');
            $f['appareil'] = $dev;
            $f['mode'] = $mode;
            $f['distance'] = $dist;
            return 'ok';
        });
        if ($res === 'ok') { fin_scan(); redirect('p.php?fait=arrivee'); }
        flash('err', 'Votre arrivée est déjà enregistrée aujourd\'hui.');
        redirect('p.php');
    }

    $res = fiche_update($uid, $jour, function (array &$f) {
        if (!$f['arrivee']) return 'sans_arrivee';
        if ($f['depart']) return 'deja';
        if (!fiche_editable($f)) return 'verrouillee';
        $f['depart'] = date('H:i:s');
        return 'ok';
    });
    if ($res === 'ok') {
        fin_scan();
        flash('ok', 'Départ enregistré à ' . date('H:i') . '. Bonne soirée !');
        redirect('p.php?fait=depart');
    }
    $msgs = [
        'sans_arrivee' => "Vous n'avez pas encore pointé votre arrivée aujourd'hui : appuyez d'abord sur « Arrivée ».",
        'deja'         => "Votre départ est déjà enregistré aujourd'hui.",
        'verrouillee'  => 'Votre fiche est déjà envoyée au DG : le départ ne peut plus être modifié.',
    ];
    flash('err', $msgs[$res] ?? 'Pointage impossible.');
    redirect('p.php');
}

$f = get_fiche($uid, $jour);
$fait = (string)($_GET['fait'] ?? '');

/* 5. Après le scan : choix entre « Arrivée » et « Départ » */
if ($scanOk) {
    $arriveeFaite = !empty($f['arrivee']);
    $departFait = !empty($f['depart']);
    page_header('Pointage', ['sub' => fmt_date($jour, true), 'active' => 'journee']);
    ?>
    <div class="card big-ok"><div class="ic">📍</div>
      <h2>Bonjour <?= e($u['prenom']) ?> !</h2>
      <p class="muted">Il est <b><?= date('H:i') ?></b>. Que voulez-vous pointer ?</p>
      <form method="post" class="choix">
        <?= csrf_field() ?>
        <button class="btn accent" type="submit" name="action" value="arrivee" <?= $arriveeFaite ? 'disabled' : '' ?>>
          <span class="big">➡️</span><span>Arrivée</span>
          <small><?= $arriveeFaite ? 'Faite à ' . e(hm($f['arrivee'])) : 'Je viens d\'arriver' ?></small>
        </button>
        <button class="btn" type="submit" name="action" value="depart" <?= (!$arriveeFaite || $departFait) ? 'disabled' : '' ?>
          data-confirm="Enregistrer votre départ maintenant (<?= date('H:i') ?>) ?">
          <span class="big">🏁</span><span>Départ</span>
          <small><?= $departFait ? 'Fait à ' . e(hm($f['depart'])) : (!$arriveeFaite ? "Pointez d'abord l'arrivée" : 'Je m\'en vais') ?></small>
        </button>
      </form>
      <p class="muted" style="margin-bottom:0">Heure d'arrivée attendue : <?= e(heure_limite()) ?></p>
    </div>
    <a class="btn ghost" href="journee.php">Annuler</a>
    <?php
    page_footer();
    exit;
}

/* 6. Arrivée tout juste enregistrée */
if ($fait === 'arrivee' && !empty($f['arrivee'])) {
    $late = is_late($f['arrivee']);
    page_header('Arrivée enregistrée', ['sub' => fmt_date($jour, true), 'active' => 'journee']);
    ?>
    <div class="card big-ok"><div class="ic"><?= $late ? '⏰' : '✅' ?></div>
      <h2>Bonjour <?= e($u['prenom']) ?> !</h2><p class="muted">Arrivée enregistrée à</p>
      <div class="time"><?= e(hm($f['arrivee'])) ?></div>
      <span class="badge <?= $late ? 'bad' : 'ok' ?>"><?= $late ? 'En retard (heure prévue : ' . e(heure_limite()) . ')' : "À l'heure" ?></span>
      <p class="muted" style="margin-bottom:0">Dans la journée, revenez sur la plateforme pour remplir votre compte rendu. Pour partir, scannez à nouveau le code QR et appuyez sur « Départ ».</p>
    </div>
    <a class="btn accent" href="journee.php">Voir ma journée</a>
    <?php
    page_footer();
    exit;
}

/* 7. Autres cas : départ enregistré, ou pas de scan */
page_header('Pointage', ['sub' => fmt_date($jour, true), 'active' => 'journee']);
if ($fait === 'depart' && !empty($f['depart'])): ?>
  <div class="card big-ok"><div class="ic">🏁</div><h2>Journée terminée</h2>
    <p class="muted">Arrivée <?= e(hm($f['arrivee'] ?? null) ?: '—') ?> · Départ <?= e(hm($f['depart'] ?? null) ?: '—') ?></p>
    <?php if (fiche_editable($f)): ?><p class="muted">N'oubliez pas d'envoyer votre compte rendu au DG.</p><?php endif; ?></div>
  <a class="btn accent" href="journee.php">Ma fiche du jour</a>
<?php else: ?>
  <div class="card big-ok"><div class="ic">📷</div><h2>Scannez le code QR de l'entrée</h2>
    <p class="muted">Ouvrez l'appareil photo de votre téléphone et visez le code QR affiché à l'entrée du bureau. Vous pourrez ensuite choisir <b>Arrivée</b> ou <b>Départ</b>.</p></div>
  <a class="btn ghost" href="journee.php">Voir ma journée</a>
<?php endif;
page_footer();
