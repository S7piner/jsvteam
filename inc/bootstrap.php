<?php
declare(strict_types=1);

define('JSV_APP', true);
require __DIR__ . '/../config.php';
date_default_timezone_set(APP_TZ);
mb_internal_encoding('UTF-8');

/* ---------- Session ---------- */
function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('jsvsuivi');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
    session_start();
}
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

/* =========================================================
   STOCKAGE EN FICHIERS JSON (pas de base de données)
   ========================================================= */
if (!is_dir(DATA_DIR)) @mkdir(DATA_DIR, 0755, true);

/* Les fichiers sont en .php avec « exit » en première ligne : illisibles depuis le navigateur. */
const STORE_HEAD = "<?php exit; ?>\n";
function store_file(string $name): string { return DATA_DIR . '/' . $name . '.php'; }
function store_decode(string $c): ?array
{
    if (str_starts_with($c, STORE_HEAD)) $c = substr($c, strlen(STORE_HEAD));
    $d = json_decode($c, true);
    return is_array($d) ? $d : null;
}

function store_read(string $name, array $default = []): array
{
    $f = store_file($name);
    if (!is_file($f)) return $default;
    $fh = fopen($f, 'r');
    if (!$fh) return $default;
    flock($fh, LOCK_SH);
    $c = stream_get_contents($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return store_decode((string)$c) ?? $default;
}

/* Lit, modifie ($fn reçoit les données par référence) et réécrit le fichier sous verrou. */
function store_update(string $name, callable $fn, array $default = [])
{
    $fh = fopen(store_file($name), 'c+');
    if (!$fh) throw new RuntimeException("Impossible d'écrire dans le dossier data/.");
    flock($fh, LOCK_EX);
    $c = stream_get_contents($fh);
    $d = store_decode((string)$c) ?? $default;
    $res = $fn($d);
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, STORE_HEAD . json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $res;
}

/* ---------- Réglages ---------- */
function settings(): array
{
    static $s = null;
    if ($s === null) {
        $s = store_read('settings');
        if (empty($s['secret']) || empty($s['borne_key']) || empty($s['qr_fixe_key'])) {
            $s = store_update('settings', function (array &$d) {
                $d += ['entreprise' => 'JSV COMMUNICATION', 'heure_limite' => '09:00', 'jours_travail' => '1,2,3,4,5'];
                if (empty($d['secret'])) $d['secret'] = bin2hex(random_bytes(32));
                if (empty($d['borne_key'])) $d['borne_key'] = bin2hex(random_bytes(12));
                if (empty($d['qr_fixe_key'])) $d['qr_fixe_key'] = bin2hex(random_bytes(10));
                $d += ['gps_actif' => '0', 'gps_lat' => '', 'gps_lng' => '', 'gps_rayon' => '150'];
                return $d;
            });
        }
    }
    return $s;
}
function setting(string $k, string $default = ''): string { return (string)(settings()[$k] ?? $default); }
function set_settings(array $values): void
{
    store_update('settings', function (array &$d) use ($values) { foreach ($values as $k => $v) $d[$k] = $v; });
}

/* ---------- Utilisateurs ---------- */
function users(): array { return store_read('users', ['next_id' => 1, 'items' => []])['items'] ?? []; }
function user_by_id(int $id): ?array { return users()[(string)$id] ?? null; }
function user_by_key(string $key): ?array
{
    if ($key === '') return null;
    foreach (users() as $u) if (($u['tel_key'] ?? '') === $key) return $u;
    return null;
}
function user_create(array $data): array
{
    return store_update('users', function (array &$d) use ($data) {
        $d += ['next_id' => 1, 'items' => []];
        $id = (int)$d['next_id'];
        $d['next_id'] = $id + 1;
        $data['id'] = $id;
        $d['items'][(string)$id] = $data;
        return $data;
    }, ['next_id' => 1, 'items' => []]);
}
function user_update(int $id, array $changes): void
{
    store_update('users', function (array &$d) use ($id, $changes) {
        if (isset($d['items'][(string)$id])) $d['items'][(string)$id] = array_merge($d['items'][(string)$id], $changes);
    });
}
function user_delete(int $id): void
{
    store_update('users', function (array &$d) use ($id) { unset($d['items'][(string)$id]); });
}
function membres(bool $actifsSeulement = true): array
{
    $l = array_filter(users(), fn($u) => $u['role'] === 'membre' && (!$actifsSeulement || !empty($u['actif'])));
    uasort($l, fn($a, $b) => strcmp(mb_strtolower($a['prenom'] . $a['nom']), mb_strtolower($b['prenom'] . $b['nom'])));
    return $l;
}

/* Création automatique du compte DG au premier lancement */
if (!is_file(store_file('users')) && DG_MOT_DE_PASSE_INITIAL !== '') {
    user_create(['nom' => 'VICHOEDO', 'prenom' => 'Junior', 'telephone' => 'dg', 'tel_key' => 'dg', 'role' => 'dg',
        'statut' => 'DG', 'poste' => 'Directeur Général', 'date_debut' => date('Y-m-d'),
        'password_hash' => password_hash(DG_MOT_DE_PASSE_INITIAL, PASSWORD_DEFAULT), 'actif' => 1,
        'created_at' => date('Y-m-d H:i:s'), 'last_login' => null, 'remember' => []]);
}

/* ---------- Fiches (un fichier par mois : fiches-2026-12.php) ---------- */
function fiche_key(int $uid, string $jour): string { return $uid . '|' . $jour; }
function fiche_store(string $jour): string { return 'fiches-' . substr($jour, 0, 7); }
function get_fiche(int $uid, string $jour): ?array { return store_read(fiche_store($jour))[fiche_key($uid, $jour)] ?? null; }
function blank_fiche(int $uid, string $jour): array
{
    return ['user_id' => $uid, 'jour' => $jour, 'arrivee' => null, 'depart' => null, 'appareil' => null, 'heures_modifiees' => 0,
        'compris' => '', 'realisations' => '', 'remarques' => '', 'obs_membre' => [], 'statut' => 'brouillon', 'envoyee_at' => null, 'vue_dg_at' => null,
        'rouverte_at' => null, 'rouverte_motif' => null, 'observations' => [], 'created_at' => now(), 'updated_at' => now()];
}
/* Modifie une fiche (créée si besoin) sous verrou. $fn reçoit la fiche par référence. */
function fiche_update(int $uid, string $jour, callable $fn)
{
    return store_update(fiche_store($jour), function (array &$d) use ($uid, $jour, $fn) {
        $k = fiche_key($uid, $jour);
        $f = $d[$k] ?? blank_fiche($uid, $jour);
        $res = $fn($f);
        if ($res !== false) { $f['updated_at'] = now(); $d[$k] = $f; }
        return $res;
    });
}
function fiches_du_jour(string $jour): array
{
    $out = [];
    foreach (store_read(fiche_store($jour)) as $f) if ($f['jour'] === $jour) $out[(int)$f['user_id']] = $f;
    return $out;
}
/* Toutes les fiches (option : d'une seule personne, ou d'une période) */
function toutes_fiches(?int $uid = null, ?string $du = null, ?string $au = null): array
{
    $out = [];
    foreach (glob(DATA_DIR . '/fiches-*.php') ?: [] as $file) {
        $mois = substr(basename($file, '.php'), 7);
        if ($du && $mois < substr($du, 0, 7)) continue;
        if ($au && $mois > substr($au, 0, 7)) continue;
        foreach (store_read(basename($file, '.php')) as $f) {
            if ($uid !== null && (int)$f['user_id'] !== $uid) continue;
            if ($du && $f['jour'] < $du) continue;
            if ($au && $f['jour'] > $au) continue;
            $out[] = $f;
        }
    }
    usort($out, fn($a, $b) => strcmp($b['jour'], $a['jour']));
    return $out;
}
function supprimer_fiches_de(int $uid): void
{
    foreach (glob(DATA_DIR . '/fiches-*.php') ?: [] as $file) {
        store_update(basename($file, '.php'), function (array &$d) use ($uid) {
            foreach ($d as $k => $f) if ((int)$f['user_id'] === $uid) unset($d[$k]);
        });
    }
}
function fiche_editable(?array $f): bool { return !$f || in_array($f['statut'], ['brouillon', 'rouverte'], true); }
function a_compte_rendu(?array $f): bool { return $f && (trim((string)$f['compris']) !== '' || trim((string)$f['realisations']) !== ''); }
function stats_personne(int $uid): array
{
    $s = ['jours' => 0, 'retards' => 0, 'envoyees' => 0, 'pos' => 0, 'neg' => 0];
    foreach (toutes_fiches($uid) as $f) {
        if ($f['arrivee']) $s['jours']++;
        if (is_late($f['arrivee'])) $s['retards']++;
        if ($f['statut'] === 'envoyee') $s['envoyees']++;
        foreach ($f['observations'] ?? [] as $o) $s[$o['type'] === 'positive' ? 'pos' : 'neg']++;
    }
    return $s;
}

/* ---------- Utilitaires ---------- */
function e($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }
function now(): string { return date('Y-m-d H:i:s'); }
function today(): string { return date('Y-m-d'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function clip(?string $s, int $max = 5000): string { return mb_substr(trim((string)$s), 0, $max); }
function tel_key(string $t): string
{
    $t = trim($t);
    if (strtolower($t) === 'dg') return 'dg';
    return substr(preg_replace('/\D/', '', $t), -8);
}
function valid_date(?string $d): bool
{
    if (!$d || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
function valid_time(?string $t): bool { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$t); }
function hm(?string $t): string { return $t ? substr($t, 0, 5) : ''; }
function heure_limite(): string { return setting('heure_limite', '09:00'); }
function is_late(?string $t): bool { return $t !== null && $t !== '' && hm($t) > heure_limite(); }
function initiales(array $u): string { return mb_strtoupper(mb_substr($u['prenom'], 0, 1) . mb_substr($u['nom'], 0, 1)); }
function nom_complet(array $u): string { return trim($u['prenom'] . ' ' . $u['nom']); }

/* ---------- Heures : durées, retards, mois ---------- */
function minutes(?string $t): ?int
{
    if (!$t || !preg_match('/^(\d{1,2}):(\d{2})/', $t, $m)) return null;
    return (int)$m[1] * 60 + (int)$m[2];
}
function duree_min(?array $f): ?int
{
    if (!$f || empty($f['arrivee']) || empty($f['depart'])) return null;
    $d = minutes($f['depart']) - minutes($f['arrivee']);
    return $d >= 0 ? $d : null;
}
function fmt_duree(?int $m): string { return $m === null ? '—' : intdiv($m, 60) . 'h' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT); }
function fmt_hm_min(?int $m): string { return $m === null ? '—' : str_pad((string)intdiv($m, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT); }
function retard_min(?string $t): int { return is_late($t) ? max(0, minutes($t) - minutes(heure_limite())) : 0; }
function fmt_min(int $m): string { return $m < 60 ? $m . ' min' : fmt_duree($m); }
function fmt_retard(int $m): string { return $m >= 60 ? '+' . intdiv($m, 60) . 'h' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT) : '+' . $m . ' min'; }

function valid_mois(?string $m): bool { return (bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)$m); }
function mois_label(string $m): string { return ucfirst(MOIS[(int)substr($m, 5, 2) - 1]) . ' ' . substr($m, 0, 4); }
function mois_decale(string $m, int $n): string { return date('Y-m', strtotime($m . '-01 ' . ($n >= 0 ? '+' : '') . $n . ' month')); }
function jours_du_mois(string $m): array
{
    $out = [];
    $n = (int)date('t', strtotime($m . '-01'));
    for ($i = 1; $i <= $n; $i++) $out[] = $m . '-' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
    return $out;
}
/* Jours de travail (1 = lundi … 7 = dimanche), réglables par le DG */
function jours_travail(): array { return array_map('intval', array_filter(explode(',', setting('jours_travail', '1,2,3,4,5')), 'strlen')); }
function est_jour_travail(string $d): bool { return in_array((int)date('N', strtotime($d)), jours_travail(), true); }
function debut_personne(array $u): string { return !empty($u['date_debut']) ? $u['date_debut'] : substr((string)($u['created_at'] ?? today()), 0, 10); }
/* Jour où la personne aurait dû venir mais n'a pas pointé (jours passés uniquement) */
function est_absence(array $u, string $d, ?array $f): bool
{
    return empty($f['arrivee']) && $d < today() && $d >= debut_personne($u) && est_jour_travail($d);
}
/* Toutes les fiches d'un mois : [user_id][jour] => fiche */
function fiches_mois(string $mois): array
{
    $out = [];
    foreach (store_read('fiches-' . $mois) as $f) $out[(int)$f['user_id']][$f['jour']] = $f;
    return $out;
}
/* Résumé d'un mois pour une personne */
function resume_mois(array $u, array $fiches, string $mois): array
{
    $r = ['presents' => 0, 'retards' => 0, 'retard_min' => 0, 'minutes' => 0, 'jours_duree' => 0, 'absences' => 0, 'envoyees' => 0, 'sans_depart' => 0, 'arr' => [], 'dep' => []];
    foreach (jours_du_mois($mois) as $d) {
        $f = $fiches[$d] ?? null;
        if (!empty($f['arrivee'])) {
            $r['presents']++;
            $r['arr'][] = minutes($f['arrivee']);
            if (is_late($f['arrivee'])) { $r['retards']++; $r['retard_min'] += retard_min($f['arrivee']); }
            if (($m = duree_min($f)) !== null) { $r['minutes'] += $m; $r['jours_duree']++; $r['dep'][] = minutes($f['depart']); }
            elseif ($d < today()) $r['sans_depart']++;
        } elseif (est_absence($u, $d, $f)) $r['absences']++;
        if ($f && $f['statut'] === 'envoyee') $r['envoyees']++;
    }
    $r['arrivee_moy'] = $r['arr'] ? (int)round(array_sum($r['arr']) / count($r['arr'])) : null;
    $r['depart_moy'] = $r['dep'] ? (int)round(array_sum($r['dep']) / count($r['dep'])) : null;
    $r['moyenne_jour'] = $r['jours_duree'] ? (int)round($r['minutes'] / $r['jours_duree']) : null;
    $r['ponctualite'] = $r['presents'] ? (int)round(100 * ($r['presents'] - $r['retards']) / $r['presents']) : null;
    return $r;
}

const JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const MOIS_C = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
function fmt_date(?string $d, bool $long = false): string
{
    if (!$d) return '';
    $ts = strtotime($d);
    $j = JOURS[(int)date('w', $ts)];
    $m = (int)date('n', $ts) - 1;
    if ($long) return ucfirst($j) . ' ' . (int)date('j', $ts) . ' ' . MOIS[$m] . ' ' . date('Y', $ts);
    return mb_substr($j, 0, 3) . '. ' . (int)date('j', $ts) . ' ' . MOIS_C[$m] . ' ' . date('Y', $ts);
}
function fmt_dt(?string $dt): string
{
    if (!$dt) return '';
    $ts = strtotime($dt);
    return (int)date('j', $ts) . ' ' . MOIS_C[(int)date('n', $ts) - 1] . ' à ' . date('H:i', $ts);
}
function random_password(int $len = 8): string
{
    $chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $s = '';
    for ($i = 0; $i < $len; $i++) $s .= $chars[random_int(0, strlen($chars) - 1)];
    return $s;
}
function base_url(): string
{
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir . '/';
}

/* ---------- QR code qui change toutes les 30 secondes ---------- */
function qr_fenetre(): int { return intdiv(time(), QR_PERIODE); }
function qr_jeton(int $fenetre): string { return substr(hash_hmac('sha256', 'qr|' . $fenetre, setting('secret')), 0, 20); }
function qr_valide(string $t): bool
{
    $w = qr_fenetre();
    foreach ([$w, $w - 1, $w - 2] as $x) if (hash_equals(qr_jeton($x), $t)) return true; // tolérance ~1 min
    return false;
}

/* ---------- QR imprimé (fixe) + vérification GPS ---------- */
function qr_fixe_url(): string { return base_url() . 'p.php?f=' . setting('qr_fixe_key'); }
function gps_configure(): bool { return setting('gps_actif') === '1' && setting('gps_lat') !== '' && setting('gps_lng') !== ''; }
function distance_m(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 2 * $r * asin(min(1, sqrt($a)));
}

/* ---------- Identifiant de l'appareil (1 téléphone = 1 personne par jour) ---------- */
function appareil_id(): string
{
    $id = $_COOKIE['jsv_dev'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $id)) {
        $id = bin2hex(random_bytes(16));
        setcookie('jsv_dev', $id, ['expires' => time() + 400 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
        $_COOKIE['jsv_dev'] = $id;
    }
    return $id;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function check_csrf(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(419);
        exit('Session expirée. Retournez en arrière et rechargez la page.');
    }
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

/* ---------- Messages flash ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- Authentification (+ « rester connecté » 30 jours) ---------- */
const REMEMBER_COOKIE = 'jsv_rem';
function set_remember(array $u): void
{
    $tok = bin2hex(random_bytes(24));
    $list = array_filter($u['remember'] ?? [], fn($r) => $r['exp'] > time());
    $list[] = ['h' => hash('sha256', $tok), 'exp' => time() + 30 * 86400];
    user_update((int)$u['id'], ['remember' => array_slice(array_values($list), -5)]);
    setcookie(REMEMBER_COOKIE, $u['id'] . ':' . $tok, ['expires' => time() + 30 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
}
function clear_remember(): void
{
    $c = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (preg_match('/^(\d+):([a-f0-9]{48})$/', $c, $m) && ($u = user_by_id((int)$m[1]))) {
        $h = hash('sha256', $m[2]);
        user_update((int)$u['id'], ['remember' => array_values(array_filter($u['remember'] ?? [], fn($r) => $r['h'] !== $h))]);
    }
    setcookie(REMEMBER_COOKIE, '', ['expires' => time() - 3600, 'path' => '/']);
}
function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) $u = user_by_id((int)$_SESSION['uid']);
    if (!$u && ($c = $_COOKIE[REMEMBER_COOKIE] ?? '') && preg_match('/^(\d+):([a-f0-9]{48})$/', $c, $m)) {
        $cand = user_by_id((int)$m[1]);
        $h = hash('sha256', $m[2]);
        foreach ($cand['remember'] ?? [] as $r) {
            if ($r['exp'] > time() && hash_equals($r['h'], $h)) { $u = $cand; session_regenerate_id(true); $_SESSION['uid'] = (int)$cand['id']; break; }
        }
    }
    if ($u && empty($u['actif'])) { $u = null; unset($_SESSION['uid']); }
    return $u;
}
function home_url(array $u): string { return $u['role'] === 'dg' ? 'dg.php' : 'journee.php'; }
function require_login(): array
{
    $u = current_user();
    if (!$u) { flash('info', 'Connectez-vous pour continuer.'); redirect('connexion.php'); }
    return $u;
}
function require_dg(): array
{
    $u = require_login();
    if ($u['role'] !== 'dg') redirect('journee.php');
    return $u;
}
function require_membre(): array
{
    $u = require_login();
    if ($u['role'] !== 'membre') redirect('dg.php');
    return $u;
}
function login_user(array $u, bool $remember): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    user_update((int)$u['id'], ['last_login' => now()]);
    if ($remember) set_remember($u);
}

/* ---------- Badges ---------- */
function status_badge(?array $f): string
{
    if (!$f || ($f['statut'] === 'brouillon' && !a_compte_rendu($f))) return '<span class="badge">Pas de compte rendu</span>';
    return match ($f['statut']) {
        'envoyee' => '<span class="badge ok">Envoyée</span>',
        'rouverte' => '<span class="badge warn">Rouverte</span>',
        default => '<span class="badge">Brouillon</span>',
    };
}
function arrival_badge(?string $t): string
{
    if (!$t) return '<span class="badge">—</span>';
    return '<span class="badge ' . (is_late($t) ? 'bad' : 'ok') . '">' . e(hm($t)) . '</span>';
}

require __DIR__ . '/layout.php';
