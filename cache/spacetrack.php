<?php
// Relais Space-Track, à lancer par cron une fois par heure :
//   5 * * * * php /chemin/vers/cache/spacetrack.php >/dev/null 2>&1
// Ce dossier est fermé au web par .htaccess ; le fichier de données est écrit dans ../datas/.

// Les identifiants Space-Track sont lus dans config.php, à côté de ce script.
// Ce fichier-ci ne contient plus aucun secret.
const CONFIG_FILE = __DIR__ . '/config.php';

const OUT_FILE = __DIR__ . '/../datas/skyfall.json';   // fichier lu par la page
const MIN_AGE  = 3300; // secondes ; garde-fou : jamais plus d'un appel par heure environ
const QUERY = 'https://www.space-track.org/basicspacedata/query/class/gp/decay_date/null-val'
            . '/periapsis/%3C300/epoch/%3Enow-10/orderby/norad_cat_id/format/json';

// Message de diagnostic, sans jamais afficher les identifiants.
function stop(string $msg, int $status = 1): void {
    if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
    echo $msg, "\n";
    error_log('Space-Track : ' . $msg);
    exit($status);
}

if (!function_exists('curl_init')) stop("L'extension PHP cURL n'est pas installée.");
if (!is_writable(__DIR__)) stop('PHP ne peut pas écrire dans ' . __DIR__ . ' : vérifiez les droits.');
if (!is_dir(dirname(OUT_FILE)) || !is_writable(dirname(OUT_FILE))) stop('Dossier de sortie absent ou protégé en écriture : ' . dirname(OUT_FILE));
if (!is_file(CONFIG_FILE)) stop('Fichier config.php absent : copiez config.sample.php en config.php et renseignez vos identifiants.');
$config = require CONFIG_FILE;
$identity = is_array($config) ? trim((string)($config['identity'] ?? '')) : '';
$password = is_array($config) ? (string)($config['password'] ?? '') : '';
if ($identity === '' || $password === '' || $identity === 'VOTRE_EMAIL') stop('Identifiants Space-Track non renseignés dans config.php.');
if (file_exists(OUT_FILE) && time() - filemtime(OUT_FILE) < MIN_AGE) stop("Fichier encore récent (moins de 55 minutes) : pas de nouvel appel.", 0);

$lock = fopen(__DIR__ . '/spacetrack.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) stop("Un autre appel est déjà en cours.", 0);   // un seul appel à la fois

// 1) Connexion : Space-Track pose un cookie de session, gardé en mémoire par cURL.
$ch = curl_init('https://www.space-track.org/ajaxauth/login');
curl_setopt_array($ch, [
    CURLOPT_COOKIEFILE     => '',     // active la gestion des cookies, sans fichier sur disque
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query(['identity' => $identity, 'password' => $password]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 60,
]);
$login = curl_exec($ch);
if ($login === false) stop('Connexion à Space-Track impossible : ' . curl_error($ch));
if (strpos($login, 'Failed') !== false) stop("Space-Track a refusé la connexion : vérifiez l'e-mail et le mot de passe.");

// 2) Requête, avec le cookie obtenu.
curl_setopt_array($ch, [CURLOPT_HTTPGET => true, CURLOPT_URL => QUERY]);
$body = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($body === false) stop("Connexion à Space-Track impossible : $err");
$rows = json_decode($body, true);
if ($code !== 200 || !is_array($rows) || empty($rows[0]['TLE_LINE1'])) {
    stop("Réponse inattendue de Space-Track (HTTP $code) : " . substr(strip_tags($body), 0, 200));
}

// On ne garde que les champs utiles à la page, pour un fichier léger.
$objects = [];
foreach ($rows as $r) {
    if (empty($r['TLE_LINE1']) || empty($r['TLE_LINE2'])) continue;
    $objects[] = [
        'n'  => $r['OBJECT_NAME']  ?? '',     // nom
        'l1' => $r['TLE_LINE1'],
        'l2' => $r['TLE_LINE2'],
        'id' => $r['OBJECT_ID']    ?? null,   // désignation internationale
        'c'  => $r['COUNTRY_CODE'] ?? null,   // pays ou organisation
        't'  => $r['OBJECT_TYPE']  ?? null,   // PAYLOAD, ROCKET BODY, DEBRIS
        'd'  => $r['LAUNCH_DATE']  ?? null,   // date de lancement
        's'  => $r['SITE']         ?? null,   // site de lancement
        'r'  => $r['RCS_SIZE']     ?? null,   // taille radar
    ];
}
$json = json_encode(['updated' => gmdate('Y-m-d H:i') . ' UTC', 'objects' => $objects], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$tmp = __DIR__ . '/skyfall.tmp';
file_put_contents($tmp, $json);
rename($tmp, OUT_FILE);
chmod(OUT_FILE, 0644);
stop('OK : ' . count($objects) . ' objets écrits dans ' . basename(OUT_FILE) . '.', 0);
