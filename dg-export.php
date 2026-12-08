<?php
require __DIR__ . '/inc/bootstrap.php';
$dg = require_dg();

$du = $_GET['du'] ?? date('Y-m-01');
$au = $_GET['au'] ?? today();
if (!valid_date($du)) $du = date('Y-m-01');
if (!valid_date($au)) $au = today();
if ($du > $au) [$du, $au] = [$au, $du];

$users = users();
$uid = (int)($_GET['u'] ?? 0);
$fiches = array_filter(toutes_fiches($uid ?: null, $du, $au), fn($f) => isset($users[(string)$f['user_id']]));
usort($fiches, fn($a, $b) => strcmp($a['jour'], $b['jour']) ?: strcmp(nom_complet($users[(string)$a['user_id']]), nom_complet($users[(string)$b['user_id']])));

$statuts = ['brouillon' => 'Brouillon', 'envoyee' => 'Envoyée', 'rouverte' => 'Rouverte'];
$rows = [['Date', 'Nom', 'Prénom', 'Statut', 'Poste', 'Téléphone', 'Arrivée', 'Retard', 'Retard (min)', 'Départ', 'Durée', 'Fiche', "Ce qu'il/elle a compris", 'Réalisations', 'Remarques', 'Observations de la personne', 'Observations positives', 'Observations négatives']];
foreach ($fiches as $f) {
    $u = $users[(string)$f['user_id']];
    $obs = $f['observations'] ?? [];
    $rows[] = [
        $f['jour'], $u['nom'], $u['prenom'], $u['statut'], $u['poste'] ?? '', '="' . $u['telephone'] . '"',
        hm($f['arrivee']), $f['arrivee'] ? (is_late($f['arrivee']) ? 'Oui' : 'Non') : '', $f['arrivee'] ? retard_min($f['arrivee']) : '', hm($f['depart']), duree_min($f) === null ? '' : fmt_duree(duree_min($f)),
        $statuts[$f['statut']] ?? $f['statut'], $f['compris'], $f['realisations'], $f['remarques'],
        implode(' | ', array_column($f['obs_membre'] ?? [], 'contenu')),
        implode(' | ', array_column(array_filter($obs, fn($o) => $o['type'] === 'positive'), 'contenu')),
        implode(' | ', array_column(array_filter($obs, fn($o) => $o['type'] === 'negative'), 'contenu')),
    ];
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="pointage-jsv_' . $du . '_' . $au . '.csv"');
echo "\xEF\xBB\xBF";
$out = fopen('php://output', 'w');
foreach ($rows as $r) fputcsv($out, $r, ';', '"', '');
fclose($out);
