<?php
/* =========================================================
   BORNE DE POINTAGE — à ouvrir sur le téléphone ou la tablette
   posé(e) à l'entrée. Affiche un QR code qui change toutes les 30 s.
   Accès protégé par une clé secrète (voir l'onglet « QR code » du DG).
   ========================================================= */
require __DIR__ . '/inc/bootstrap.php';

$k = (string)($_GET['k'] ?? '');
if (!hash_equals(setting('borne_key'), $k)) {
    http_response_code(403);
    exit('Lien de borne invalide. Demandez le lien à jour au DG (onglet « QR code »).');
}

/* Petit service JSON appelé par la page pour obtenir le code en cours */
if (isset($_GET['json'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $w = qr_fenetre();
    echo json_encode([
        'url' => base_url() . 'p.php?t=' . qr_jeton($w),
        'reste' => QR_PERIODE - (time() % QR_PERIODE),
        'periode' => QR_PERIODE,
        'heure' => date('H:i'),
    ]);
    exit;
}
$entreprise = setting('entreprise', 'JSV COMMUNICATION');
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#14213d">
<title>Borne de pointage · <?= e($entreprise) ?></title>
<link rel="stylesheet" href="assets/app.css?v=6">
</head>
<body class="borne">
<div class="borne-wrap">
  <div class="brandbar"><div class="logo-sm">JSV</div><span><?= e($entreprise) ?></span></div>
  <p class="borne-clock" id="clock">--:--</p>
  <p class="borne-date" id="date"></p>
  <div class="qr-box" id="qr"></div>
  <div class="bar"><i id="bar"></i></div>
  <p class="borne-help"><b>Scannez avec l'appareil photo de votre téléphone</b><br>pour pointer votre arrivée ou votre départ.</p>
  <div class="borne-err" id="err">Connexion perdue… nouvel essai en cours.</div>
</div>
<script src="assets/qrcode.js"></script>
<script>
(function () {
  var endpoint = 'borne.php?k=<?= e(rawurlencode($k)) ?>&json=1';
  var timer = null, reste = 30, periode = 30;

  function horloge() {
    var d = new Date();
    document.getElementById('clock').textContent = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
    document.getElementById('date').textContent = d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  }
  function dessiner(url) {
    var qr = qrcode(0, 'M');
    qr.addData(url);
    qr.make();
    document.getElementById('qr').innerHTML = qr.createSvgTag({ cellSize: 8, margin: 2, scalable: true });
  }
  function barre() {
    document.getElementById('bar').style.width = Math.max(0, (reste / periode) * 100) + '%';
  }
  function charger() {
    clearTimeout(timer);
    fetch(endpoint, { cache: 'no-store' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (d) {
        document.getElementById('err').style.display = 'none';
        dessiner(d.url);
        periode = d.periode; reste = d.reste; barre();
        timer = setTimeout(charger, d.reste * 1000 + 300);
      })
      .catch(function () {
        document.getElementById('err').style.display = 'block';
        timer = setTimeout(charger, 5000);
      });
  }
  setInterval(function () { horloge(); reste--; barre(); }, 1000);
  horloge(); charger();
  /* Garde l'écran allumé si le navigateur le permet */
  if ('wakeLock' in navigator) { var lock = function () { navigator.wakeLock.request('screen').catch(function () {}); }; lock(); document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') lock(); }); }
})();
</script>
</body>
</html>
