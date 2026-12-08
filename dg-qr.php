<?php
require __DIR__ . '/inc/bootstrap.php';
$dg = require_dg();

if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'gps_position') {
        $lat = (float)($_POST['lat'] ?? 0);
        $lng = (float)($_POST['lng'] ?? 0);
        if ($lat === 0.0 && $lng === 0.0) flash('err', 'Position introuvable. Réessayez au bureau avec la localisation activée.');
        else { set_settings(['gps_lat' => (string)$lat, 'gps_lng' => (string)$lng, 'gps_actif' => '1']); flash('ok', 'Position du bureau enregistrée. La vérification GPS est activée.'); }
    } elseif ($action === 'gps_config') {
        $rayon = max(30, min(2000, (int)($_POST['rayon'] ?? 150)));
        set_settings(['gps_actif' => !empty($_POST['actif']) ? '1' : '0', 'gps_rayon' => (string)$rayon]);
        flash('ok', 'Réglages GPS enregistrés.');
    } elseif ($action === 'nouvelle_affiche') {
        set_settings(['qr_fixe_key' => bin2hex(random_bytes(10))]);
        flash('ok', "Nouvelle affiche créée. L'ancienne ne fonctionne plus : imprimez la nouvelle et remplacez-la à l'entrée.");
    } elseif ($action === 'nouvelle_cle') {
        set_settings(['borne_key' => bin2hex(random_bytes(12))]);
        flash('ok', "Nouveau lien de borne créé. L'ancien lien ne fonctionne plus.");
    }
    redirect('dg-qr.php');
}

$lienFixe = qr_fixe_url();
$lienBorne = base_url() . 'borne.php?k=' . setting('borne_key');
$local = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true) || str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost:');
$gpsPos = setting('gps_lat') !== '';
page_header('QR code de pointage', ['active' => 'qr', 'wide' => true]);
?>
<?php if ($local): ?>
<div class="flash err">Vous êtes sur « localhost » : les téléphones ne peuvent pas ouvrir cette adresse. Pour tester avec un téléphone, ouvrez le site avec l'adresse IP de votre ordinateur (ex. http://192.168.1.10/…) ou mettez-le en ligne, puis réimprimez l'affiche.</div>
<?php endif; ?>
<div class="grid2">
<div class="card">
  <h2>Option 1 — Affiche à imprimer <span class="badge ok">La plus simple</span></h2>
  <p class="muted" style="margin-top:0">Imprimez ce code une seule fois et collez-le à l'entrée. Chacun le scanne en arrivant, puis en partant.</p>
  <div style="text-align:center"><div id="qr-fixe" class="qr-frame"></div></div>
  <a class="btn accent" href="affiche.php" target="_blank" rel="noopener">Imprimer l'affiche (A4)</a>
  <p class="muted" style="margin-bottom:0">⚠️ Un code imprimé peut être pris en photo. Activez la <b>vérification GPS</b> ci-dessous pour que le pointage ne marche qu'au bureau.</p>
</div>

<div class="card">
  <h2>Vérification GPS <?= gps_configure() ? '<span class="badge ok">Activée</span>' : '<span class="badge">Désactivée</span>' ?></h2>
  <p class="muted" style="margin-top:0">Avec l'affiche, le téléphone doit se trouver près du bureau pour pointer. Le site doit être en <b>HTTPS</b> (SSL activé) pour que la localisation fonctionne.</p>
  <form method="post" id="posform">
    <?= csrf_field() ?><input type="hidden" name="action" value="gps_position">
    <input type="hidden" name="lat" id="plat"><input type="hidden" name="lng" id="plng">
    <button class="btn" type="button" id="posbtn">📍 Je suis au bureau : enregistrer sa position</button>
    <p class="muted" id="posmsg" style="margin-bottom:0"><?= $gpsPos ? 'Position enregistrée : <a href="https://www.google.com/maps?q=' . e(setting('gps_lat')) . ',' . e(setting('gps_lng')) . '" target="_blank" rel="noopener">voir sur la carte</a>.' : 'Aucune position enregistrée pour le moment.' ?></p>
  </form>
  <?php if ($gpsPos): ?>
  <form method="post" style="margin-top:6px">
    <?= csrf_field() ?><input type="hidden" name="action" value="gps_config">
    <label class="check" style="display:flex;gap:10px;align-items:center;color:var(--ink);font-weight:500;font-size:15px">
      <input type="checkbox" name="actif" value="1" <?= setting('gps_actif') === '1' ? 'checked' : '' ?> style="width:20px;height:20px"> Exiger d'être au bureau pour pointer avec l'affiche</label>
    <label for="rayon">Distance maximale autorisée (mètres)</label>
    <input id="rayon" name="rayon" type="number" min="30" max="2000" step="10" value="<?= e(setting('gps_rayon', '150')) ?>">
    <button class="btn ghost" type="submit">Enregistrer</button>
  </form>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Option 2 — Borne (code qui change)</h2>
  <p class="muted" style="margin-top:0">Ouvrez ce lien sur un téléphone ou une tablette posé à l'entrée : le code change toutes les 30 secondes, une photo ne sert donc à rien. Pas besoin de GPS.</p>
  <input id="lien" value="<?= e($lienBorne) ?>" readonly onclick="this.select()">
  <div class="row">
    <button class="btn" type="button" onclick="navigator.clipboard.writeText(document.getElementById('lien').value).then(function(){alert('Lien copié');},function(){document.getElementById('lien').select();})">Copier le lien</button>
    <a class="btn accent" href="<?= e($lienBorne) ?>" target="_blank" rel="noopener">Ouvrir la borne</a>
  </div>
  <p class="muted">Pour l'ouvrir sur l'appareil de l'entrée, scannez ce code avec lui :</p>
  <div style="text-align:center"><div id="qr-lien" class="qr-frame"></div></div>
  <p class="muted" style="margin-bottom:0">Ne partagez pas ce lien avec le personnel.</p>
</div>

<div class="card">
  <h2>Code ou lien compromis ?</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="nouvelle_affiche">
    <button class="btn ghost" style="margin-top:0" type="submit" data-confirm="Créer une nouvelle affiche ? L'affiche actuelle ne fonctionnera plus : il faudra imprimer la nouvelle.">Créer une nouvelle affiche</button></form>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="nouvelle_cle">
    <button class="btn ghost" type="submit" data-confirm="Créer un nouveau lien de borne ? L'ancien ne fonctionnera plus.">Créer un nouveau lien de borne</button></form>
</div>

</div>
<script src="assets/qrcode.js"></script>
<script>
(function () {
  function draw(id, text, cell) { var q = qrcode(0, 'M'); q.addData(text); q.make(); document.getElementById(id).innerHTML = q.createSvgTag({ cellSize: cell, margin: 1 }); }
  draw('qr-fixe', <?= json_encode($lienFixe) ?>, 5);
  draw('qr-lien', <?= json_encode($lienBorne) ?>, 3);
  document.getElementById('posbtn').addEventListener('click', function () {
    var m = document.getElementById('posmsg');
    if (!navigator.geolocation) { m.textContent = "La localisation n'est pas disponible sur ce navigateur."; return; }
    m.textContent = 'Recherche de la position… (restez au bureau)';
    navigator.geolocation.getCurrentPosition(function (p) {
      document.getElementById('plat').value = p.coords.latitude;
      document.getElementById('plng').value = p.coords.longitude;
      document.getElementById('posform').submit();
    }, function (e) {
      m.textContent = e.code === 1 ? 'Localisation refusée. Autorisez-la dans le navigateur (le site doit être en HTTPS).' : 'Position introuvable. Activez le GPS et réessayez.';
    }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
  });
})();
</script>
<?php page_footer();
