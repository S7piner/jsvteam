<?php
/* ---------- Icônes ---------- */
function icon(string $n): string
{
    $p = [
        'home'  => '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M1 21c0-4 4-6 8-6s8 2 8 6"/><path d="M17 4a4 4 0 0 1 0 8M23 21c0-3-2-5-5-5.6"/>',
        'gear'  => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'list'  => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'user'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'doc'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
        'qr'    => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 17h4v4h-4"/>',
        'eye'   => '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>',
        'cal'   => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M8 14h2M14 14h2M8 18h2"/>',
        'out'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'dl'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
    ][$n] ?? '';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function nav_items(array $u): array
{
    return $u['role'] === 'dg'
        ? [['dg', 'dg.php', 'home', "Aujourd'hui"], ['pointages', 'dg-pointages.php', 'cal', 'Pointages'], ['personnel', 'dg-personnel.php', 'users', 'Personnel'], ['qr', 'dg-qr.php', 'qr', 'QR code'], ['reglages', 'dg-reglages.php', 'gear', 'Réglages']]
        : [['journee', 'journee.php', 'clock', 'Ma journée'], ['historique', 'historique.php', 'cal', 'Mes heures'], ['profil', 'profil.php', 'user', 'Profil']];
}

/* ---------- En-tête de page ----------
   $o : sub (sous-titre), back (lien retour), active (onglet actif), bare (sans bandeau),
        wide (page large), actions (HTML affiché à droite du titre) */
function page_header(string $title, array $o = []): void
{
    $u = current_user();
    $GLOBALS['__active'] = $o['active'] ?? '';
    $entreprise = setting('entreprise', 'JSV COMMUNICATION');
    $active = $o['active'] ?? '';
    /* Pages sans connexion (connexion, inscription…) : mise en page avec panneau de marque */
    $auth = !$u && empty($o['bare']);
    $GLOBALS['__auth'] = $auth;
    ?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#14213d">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="format-detection" content="telephone=no">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · <?= e($entreprise) ?></title>
<link rel="icon" href="assets/icon-192.png">
<link rel="apple-touch-icon" href="assets/icon-192.png">
<link rel="stylesheet" href="assets/app.css?v=7">
</head>
<body class="<?= $u ? 'has-nav' : ($auth ? 'guest auth-page' : 'guest landing-page') ?>">
<?php if ($u): ?>
<aside class="side">
  <div class="brandbar"><div class="logo-sm">JSV</div><span><?= e($entreprise) ?></span></div>
  <?php foreach (nav_items($u) as [$key, $href, $ic, $label]): ?>
    <a class="nl <?= $active === $key ? 'on' : '' ?>" href="<?= $href ?>"><?= icon($ic) ?><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
  <div class="me">
    <div class="avatar"><?= e(initiales($u)) ?></div>
    <div class="grow"><b><?= e(nom_complet($u)) ?></b><span><?= $u['role'] === 'dg' ? 'Direction' : e($u['statut']) ?></span></div>
    <form method="post" action="deconnexion.php"><?= csrf_field() ?><button type="submit" title="Se déconnecter" aria-label="Se déconnecter"><?= icon('out') ?></button></form>
  </div>
</aside>
<?php endif; ?>
<main id="app" class="<?= !empty($o['wide']) ? 'wide' : '' ?>">
<?php if ($auth): ?>
<div class="auth">
  <aside class="auth-side">
    <a class="brandbar" href="index.php"><div class="logo-sm">JSV</div><span><?= e($entreprise) ?></span></a>
    <div class="auth-pitch">
      <h2>Je scanne,<br><em>je suis pointé.</em></h2>
      <p>Arrivées et départs par code QR, compte rendu de la journée et suivi par la direction.</p>
      <ul class="auth-points">
        <li><?= icon('qr') ?>Pointage « Arrivée » / « Départ » en un scan</li>
        <li><?= icon('doc') ?>Compte rendu envoyé au DG chaque jour</li>
        <li><?= icon('cal') ?>Heures regroupées par semaine et par mois</li>
      </ul>
    </div>
    <small>© <?= date('Y') ?> <?= e($entreprise) ?></small>
  </aside>
  <section class="auth-main"><div class="auth-box">
    <?php if (!empty($o['back'])): ?><a class="back" href="<?= e($o['back']) ?>">← Retour</a><?php endif; ?>
    <h1><?= e($title) ?></h1>
    <?php if (!empty($o['sub'])): ?><p class="muted auth-sub"><?= e($o['sub']) ?></p><?php endif; ?>
<?php elseif (empty($o['bare'])): ?>
<header class="top">
  <?php if (!empty($o['back'])): ?><a class="back" href="<?= e($o['back']) ?>">← Retour</a><?php endif; ?>
  <div class="top-row">
    <div class="grow"><small><?= e($o['sub'] ?? $entreprise) ?></small><h1><?= e($title) ?></h1></div>
    <?php if (!empty($o['actions'])): ?><div class="top-actions"><?= $o['actions'] ?></div><?php endif; ?>
  </div>
</header>
<?php endif; ?>
<?php if (empty($o['noflash'])) foreach (flashes() as [$type, $msg]): ?>
  <div class="flash <?= e($type) ?>"><?= e($msg) ?></div>
<?php endforeach;
}

/* ---------- Pied de page + navigation mobile ---------- */
function page_footer(): void
{
    $u = current_user();
    $active = $GLOBALS['__active'] ?? '';
    if (!empty($GLOBALS['__auth'])) echo "</div></section></div>\n";
    echo "</main>\n";
    if ($u) {
        echo '<nav id="nav">';
        foreach (nav_items($u) as [$key, $href, $ic, $label]) {
            echo '<a href="' . $href . '" class="' . ($active === $key ? 'on' : '') . '">' . icon($ic) . '<span>' . e($label) . '</span></a>';
        }
        echo '</nav>';
    }
    ?>
<script>
/* Confirmation avant les actions importantes (attribut data-confirm) */
document.addEventListener('click', function (ev) {
  var el = ev.target.closest('[data-confirm]');
  if (el && !confirm(el.getAttribute('data-confirm'))) { ev.preventDefault(); ev.stopPropagation(); }
}, true);
/* Lignes de tableau cliquables (attribut data-href) */
document.addEventListener('click', function (ev) {
  var tr = ev.target.closest('tr[data-href]');
  if (tr && !ev.target.closest('a,button,input,select,textarea')) location.href = tr.getAttribute('data-href');
});
/* Recherche instantanée dans les listes (attribut data-search) */
document.querySelectorAll('[data-filter]').forEach(function (inp) {
  inp.addEventListener('input', function () {
    var v = inp.value.toLowerCase();
    document.querySelectorAll('[data-search]').forEach(function (r) { r.style.display = r.getAttribute('data-search').indexOf(v) > -1 ? '' : 'none'; });
  });
});
/* Évite le double envoi des formulaires */
document.querySelectorAll('form').forEach(function (f) {
  f.addEventListener('submit', function () { setTimeout(function () { f.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; }); }, 0); });
});
</script>
</body>
</html>
<?php
}

/* ---------- Champs de formulaire réutilisés ---------- */
function statut_select(string $name, string $current): string
{
    $h = '<select name="' . e($name) . '" id="' . e($name) . '">';
    foreach (['Stagiaire', 'Employé'] as $s) $h .= '<option' . ($current === $s ? ' selected' : '') . '>' . $s . '</option>';
    return $h . '</select>';
}

/* ---------- Navigation par jour / par mois : ‹ libellé › ---------- */
function nav_periode(string $label, string $prevUrl, ?string $nextUrl, ?string $todayUrl = null): string
{
    $h = '<div class="datenav"><a class="arr" href="' . e($prevUrl) . '" aria-label="Précédent">‹</a><span class="lbl">' . e($label) . '</span>';
    $h .= $nextUrl ? '<a class="arr" href="' . e($nextUrl) . '" aria-label="Suivant">›</a>' : '<span class="arr off">›</span>';
    $h .= '</div>';
    if ($todayUrl) $h .= '<a class="btn sm ghost" href="' . e($todayUrl) . '">Aujourd\'hui</a>';
    return $h;
}

/* ---------- Affichage d'une heure de pointage ---------- */
function cell_arrivee(?string $t): string
{
    if (!$t) return '<span class="t none">—</span>';
    $r = retard_min($t);
    return '<span class="t ' . ($r ? 'bad' : 'ok') . '">' . e(hm($t)) . '</span>' . ($r ? ' <span class="late">' . e(fmt_retard($r)) . '</span>' : '');
}
function cell_depart(?array $f, string $jour): string
{
    if (!empty($f['depart'])) return '<span class="t">' . e(hm($f['depart'])) . '</span>';
    if (empty($f['arrivee'])) return '<span class="t none">—</span>';
    return $jour === today() ? '<span class="badge info">En cours</span>' : '<span class="badge warn">Non pointé</span>';
}

/* ---------- Résumé du mois (4 chiffres clés) ---------- */
function stats_mois(array $r): string
{
    ob_start(); ?>
<div class="stats s4">
  <div class="stat"><span>Jours présents</span><b><?= $r['presents'] ?></b><small><?= $r['absences'] ? $r['absences'] . ' absence' . ($r['absences'] > 1 ? 's' : '') : 'Aucune absence' ?></small></div>
  <div class="stat"><span>Heures travaillées</span><b><?= e(fmt_duree($r['minutes'])) ?></b><small>Moyenne <?= e(fmt_duree($r['moyenne_jour'])) ?> / jour</small></div>
  <div class="stat <?= $r['retards'] ? 'bad' : '' ?>"><span>Retards</span><b><?= $r['retards'] ?></b><small><?= $r['retards'] ? 'Cumul ' . e(fmt_min($r['retard_min'])) : 'Ponctualité parfaite' ?></small></div>
  <div class="stat"><span>Arrivée moyenne</span><b><?= e(fmt_hm_min($r['arrivee_moy'])) ?></b><small>Départ moyen <?= e(fmt_hm_min($r['depart_moy'])) ?></small></div>
</div>
<?php return (string)ob_get_clean();
}

/* ---------- Feuille d'heures d'une personne pour un mois, regroupée par semaine ----------
   $lien : fn(string $jour): string — adresse de la fiche du jour */
function tableau_mois(array $p, string $mois, array $fiches, callable $lien): string
{
    $semaines = [];
    foreach (jours_du_mois($mois) as $d) {
        $f = $fiches[$d] ?? null;
        $aPointe = !empty($f['arrivee']);
        if (!$aPointe && ($d > today() || !est_jour_travail($d) || $d < debut_personne($p))) continue;
        $semaines[date('o-W', strtotime($d))][] = $d;
    }
    if (!$semaines) return '<div class="empty">Aucune journée à afficher pour ce mois.</div>';
    ob_start(); ?>
<div class="table-wrap"><table class="table hours">
  <thead><tr><th>Jour</th><th>Arrivée</th><th>Départ</th><th class="r">Durée</th><th class="hide-sm">Compte rendu</th></tr></thead>
  <?php foreach ($semaines as $jours):
      $tot = 0; $ret = 0; $pres = 0;
      foreach ($jours as $d) { $f = $fiches[$d] ?? null; if (!empty($f['arrivee'])) { $pres++; if (is_late($f['arrivee'])) $ret++; } $tot += duree_min($f) ?? 0; }
      $d1 = $jours[0]; $d2 = end($jours); ?>
  <tbody>
    <tr class="week"><th colspan="5">Semaine du <?= (int)date('j', strtotime($d1)) ?><?= $d1 !== $d2 ? ' au ' . (int)date('j', strtotime($d2)) : '' ?> <?= e(MOIS_C[(int)date('n', strtotime($d1)) - 1]) ?>
      <span><?= $pres ?> jour<?= $pres > 1 ? 's' : '' ?> · <b><?= e(fmt_duree($tot)) ?></b><?= $ret ? ' · <em>' . $ret . ' retard' . ($ret > 1 ? 's' : '') . '</em>' : '' ?></span></th></tr>
    <?php foreach ($jours as $d): $f = $fiches[$d] ?? null; $ts = strtotime($d); $abs = est_absence($p, $d, $f); ?>
      <tr data-href="<?= e($lien($d)) ?>" class="<?= $abs ? 'absent' : '' ?><?= $d === today() ? ' is-today' : '' ?>">
        <td><a class="day" href="<?= e($lien($d)) ?>"><b><?= ucfirst(mb_substr(JOURS[(int)date('w', $ts)], 0, 3)) ?>.</b> <?= (int)date('j', $ts) ?></a></td>
        <?php if ($abs): ?>
          <td colspan="3"><span class="badge bad">Absent</span></td>
        <?php elseif (empty($f['arrivee']) && $d === today()): ?>
          <td colspan="3"><span class="muted">Pas encore arrivé</span></td>
        <?php else: ?>
          <td><?= cell_arrivee($f['arrivee'] ?? null) ?></td>
          <td><?= cell_depart($f, $d) ?></td>
          <td class="r"><b class="num"><?= e(fmt_duree(duree_min($f))) ?></b></td>
        <?php endif; ?>
        <td class="hide-sm"><?= status_badge($f) ?><?php $n = count($f['obs_membre'] ?? []); if ($n): ?> <span class="badge"><?= $n ?> obs.</span><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
  <?php endforeach; ?>
</table></div>
<?php return (string)ob_get_clean();
}
