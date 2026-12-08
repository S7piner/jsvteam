<?php
/* Affiche A4 à imprimer et à coller à l'entrée (réservée au DG) */
require __DIR__ . '/inc/bootstrap.php';
$dg = require_dg();
$entreprise = setting('entreprise', 'JSV COMMUNICATION');
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Affiche de pointage · <?= e($entreprise) ?></title>
<style>
@page{size:A4 portrait;margin:0}
*{box-sizing:border-box}
html,body{margin:0;background:#e5e7eb;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#14213d;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.page{width:210mm;height:297mm;margin:16px auto;background:#fff;display:flex;flex-direction:column;align-items:center;text-align:center;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.12)}
.head{width:100%;background:#14213d;color:#fff;padding:16mm 14mm 12mm;border-bottom:3mm solid #f28c28}
.brand{display:inline-flex;align-items:center;gap:4mm;font-weight:800;letter-spacing:.06em;font-size:14pt}
.logo{width:14mm;height:14mm;border-radius:4mm;background:#fff;color:#14213d;display:grid;place-items:center;font-size:11pt;font-weight:800}
.head h1{font-size:34pt;margin:8mm 0 2mm;letter-spacing:-.01em}
.head p{margin:0;font-size:15pt;opacity:.85}
.qr{margin:12mm 0 6mm;padding:6mm;border:1mm solid #14213d;border-radius:8mm}
.qr svg{display:block;width:115mm;height:115mm}
.steps{display:flex;gap:6mm;padding:0 14mm;margin-top:4mm}
.step{flex:1;background:#f4f5f9;border-radius:5mm;padding:5mm 4mm}
.step b{display:grid;place-items:center;width:10mm;height:10mm;border-radius:50%;background:#f28c28;color:#fff;margin:0 auto 3mm;font-size:13pt}
.step span{font-size:12.5pt;line-height:1.35}
.foot{margin-top:auto;padding:0 14mm 12mm;font-size:11pt;color:#6b7280}
.tools{text-align:center;margin:16px}
.tools button{font:inherit;font-weight:700;padding:12px 22px;border:0;border-radius:12px;background:#f28c28;color:#fff;cursor:pointer}
@media print{html,body{background:#fff}.page{margin:0;box-shadow:none;zoom:1!important}.tools{display:none}}
</style>
</head>
<body>
<div class="tools"><button onclick="window.print()">🖨️ Imprimer</button></div>
<div class="page">
  <div class="head">
    <div class="brand"><div class="logo">JSV</div><?= e($entreprise) ?></div>
    <h1>Pointage du personnel</h1>
    <p>Scannez ce code en arrivant et en partant</p>
  </div>
  <div class="qr" id="qr"></div>
  <div class="steps">
    <div class="step"><b>1</b><span>Ouvrez l'<strong>appareil photo</strong> de votre téléphone</span></div>
    <div class="step"><b>2</b><span>Visez le code et <strong>ouvrez le lien</strong></span></div>
    <div class="step"><b>3</b><span>Appuyez sur <strong>Arrivée</strong> ou <strong>Départ</strong></span></div>
  </div>
  <div class="foot">Le soir, scannez à nouveau pour pointer votre départ, puis envoyez votre compte rendu au DG depuis la plateforme.</div>
</div>
<script src="assets/qrcode.js"></script>
<script>
var q = qrcode(0, 'M'); q.addData(<?= json_encode(qr_fixe_url()) ?>); q.make();
document.getElementById('qr').innerHTML = q.createSvgTag({ cellSize: 10, margin: 2, scalable: true });
/* Sur téléphone : réduit l'aperçu à la largeur de l'écran (l'impression reste en A4) */
function ajuster() { var p = document.querySelector('.page'); var z = Math.min(1, (window.innerWidth - 16) / 794); p.style.zoom = z < 1 ? z : ''; }
window.addEventListener('resize', ajuster); ajuster();
window.addEventListener('beforeprint', function () { document.querySelector('.page').style.zoom = ''; });
window.addEventListener('afterprint', ajuster);
</script>
</body>
</html>
