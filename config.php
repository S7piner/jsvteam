<?php
/* =========================================================
   CONFIGURATION — rien d'obligatoire à changer
   ========================================================= */
if (!defined('JSV_APP')) { http_response_code(403); exit; }

define('APP_TZ', 'Africa/Porto-Novo');      // heure du Bénin
define('DATA_DIR', __DIR__ . '/data');      // dossier où sont enregistrées les données
define('QR_PERIODE', 30);                   // le QR code change toutes les 30 secondes

/* Compte du DG créé automatiquement au premier lancement (identifiant : dg).
   Le mot de passe initial n'est PAS dans ce fichier : il est dans config.local.php,
   un fichier privé qui n'est jamais publié sur GitHub. S'il n'existe pas, il est
   créé au premier lancement avec un mot de passe aléatoire : ouvrez-le pour le lire,
   puis changez le mot de passe dans Réglages. */
define('CONFIG_LOCAL', __DIR__ . '/config.local.php');
if (!is_file(CONFIG_LOCAL)) {
    $mdp = '';
    $c = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    for ($i = 0; $i < 12; $i++) $mdp .= $c[random_int(0, strlen($c) - 1)];
    @file_put_contents(CONFIG_LOCAL, "<?php
/* Fichier privé — ne pas publier. Mot de passe initial du compte DG (identifiant : dg). */
return ['dg_mot_de_passe' => " . var_export($mdp, true) . "];
");
}
$local = is_file(CONFIG_LOCAL) ? (require CONFIG_LOCAL) : [];
define('DG_MOT_DE_PASSE_INITIAL', (string)($local['dg_mot_de_passe'] ?? ''));
