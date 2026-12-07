<?php
/**
 * POST /plugins/gestion/public/api/device_checkin.php
 *
 * Enregistre ou met à jour un appareil kiosque dans glpi_plugin_gestion_devices.
 * Identification : serial (header X-Device-Serial) + IP client.
 * Authentification : Token GLPI v1 (App-Token + User-Token) ou v3 (Bearer OAuth).
 *
 * Request Headers :
 *   Authorization: Bearer <token>           (v3) OU App-Token + User-Token (v1) (obligatoire)
 *   X-Device-Serial: <serial_ipad>          (obligatoire)
 *
 * Request Body (JSON) :
 *   { "name": "Tablette Accueil RDC" }      (optionnel)
 *
 * Responses :
 *   200 { ok:true,  status:"active",  device_id:42, serial:"...", ip:"...", name:"...", message:"registered|updated" }
 *   400 { ok:false, error:"missing_serial|invalid_serial" }
 *   403 { ok:false, error:"device_banned",   serial:"..." }
 *   403 { ok:false, error:"missing_sign_right" }   (1.8.9 : compte sans « Documents à signer → Signer »)
 *   500 { ok:false, error:"db_error",        detail:"..." }
 *
 * 1.8.9 : CORS comme les autres points d'entrée du plugin (bl_prepare.php…) : origine autorisée = variable
 * d'environnement GLPI_API_CORS_ORIGIN, « * » par défaut (PluginGestionApiAuth::sendCorsHeaders) ; l'origine
 * reçue n'est plus renvoyée telle quelle.
 *
 * @package PluginGestion
 * @since   1.7.0_alpha1
 */

declare(strict_types=1);

define('NOLOGIN',          1);
define('NOHEADER',         1);
define('NOTOKENRENEWAL',   1);

require_once PLUGIN_GESTION_DIR . '/inc/apiauth.class.php';
require_once PLUGIN_GESTION_DIR . '/inc/remotesign.class.php';
PluginGestionApiAuth::requireBlModule(); // module « Bons de livraison » coupé : refus

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

// ─── CORS ─────────────────────────────────────────────────────────────────────
PluginGestionApiAuth::sendCorsHeaders('POST, OPTIONS');

// ─── Helpers ─────────────────────────────────────────────────────────────────
function dc_jexit(int $code, array $payload): never
{
    if (class_exists('PluginGestionLogger')) {
        PluginGestionLogger::apiResponse($code, $payload);
    }
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function dc_client_ip(): string
{
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'] as $key) {
        $val = $_SERVER[$key] ?? '';
        if ($val !== '') {
            // X-Forwarded-For peut contenir plusieurs IPs séparées par virgule
            return trim(explode(',', $val)[0]);
        }
    }
    return '0.0.0.0';
}

// ─── Méthode ─────────────────────────────────────────────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    dc_jexit(405, ['ok' => false, 'error' => 'method_not_allowed']);
}

// ─── Authentification GLPI (Token v1/v3) ─────────────────────────────────────
$auth = PluginGestionApiAuth::authenticateRequest(false, true); // session temporaire : rien n'est rejoue vers GLPI
if (empty($auth['ok'])) {
    dc_jexit(
        (int)($auth['code'] ?? 401),
        ['ok' => false, 'error' => (string)($auth['error'] ?? 'auth_failed'), 'message' => (string)($auth['message'] ?? 'Authentification API invalide')]
    );
}

// ─── Compte de la tablette : « Documents à signer → Signer » (1.8.9) ─────────
$denied = PluginGestionRemoteSign::deviceAccountDenied('device_checkin');
if ($denied !== null) {
    dc_jexit(403, $denied);
}

// ─── Lecture serial ───────────────────────────────────────────────────────────
$allHeaders = function_exists('getallheaders') ? getallheaders() : [];
// Normalisation des clés (case-insensitive en PHP != Apache)
$headersCi = [];
foreach ($allHeaders as $k => $v) {
    $headersCi[strtolower($k)] = $v;
}

$serial = trim($headersCi['x-device-serial'] ?? '');
if ($serial === '') {
    dc_jexit(400, ['ok' => false, 'error' => 'missing_serial']);
}
if (!PluginGestionRemoteSign::validSerial($serial)) {
    dc_jexit(400, PluginGestionRemoteSign::refuse('device_checkin', 'invalid_serial', 'n° de série ' . $serial));
}

// ─── Lecture body JSON optionnel ─────────────────────────────────────────────
$body = (string) (file_get_contents('php://input') ?: '');
$bodyJson = [];
if ($body !== '' && str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
    $parsed = json_decode($body, true);
    if (is_array($parsed)) {
        $bodyJson = $parsed;
    }
}

// Nom facultatif : texte seul (un tableau est ignoré), sans caractère de contrôle, 255 caractères au plus (colonne).
$nameProvided = null;
if (isset($bodyJson['name']) && is_scalar($bodyJson['name'])) {
    $nameProvided = mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]/', ' ', mb_scrub((string)$bodyJson['name'], 'UTF-8'))), 0, 255, 'UTF-8');
}
$clientIp     = dc_client_ip();

// ─── Rate limiting simple : max 1 checkin / 5s par serial ────────────────────
// Utilise APCu si disponible, sinon skip (la DB sert de filet)
if (function_exists('apcu_fetch')) {
    $rateKey = 'gestion_checkin_' . md5($serial);
    if (apcu_fetch($rateKey) !== false) {
        dc_jexit(429, ['ok' => false, 'error' => 'rate_limited']);
    }
    apcu_store($rateKey, 1, 5);
}

// ─── DB ──────────────────────────────────────────────────────────────────────
global $DB;
$table  = 'glpi_plugin_gestion_devices';
$esc    = fn(string $v): string => $DB->escape($v);

// Chercher appareil existant
$res = $DB->doQuery(
    "SELECT `id`, `status`, `name` FROM `$table`
     WHERE `serial` = '" . $esc($serial) . "'
     LIMIT 1"
);

if (!$res) {
    dc_jexit(500, ['ok' => false, 'error' => 'db_error', 'detail' => $DB->error()]);
}

if ($DB->numrows($res) === 0) {
    // ── Nouveau device : INSERT ───────────────────────────────────────────────
    $insertName = $nameProvided ?? null;
    $ok = $DB->insert($table, [
        'serial'        => $serial,
        'ip'            => $clientIp,
        'name'          => $insertName,
        'last_seen'     => date('Y-m-d H:i:s'),
        'status'        => 'active',
        'date_creation' => date('Y-m-d H:i:s'),
    ]);
    if (!$ok) {
        dc_jexit(500, ['ok' => false, 'error' => 'db_error', 'detail' => $DB->error()]);
    }
    $deviceId = $DB->insertId();
    // Enregistrement automatique (compte qui a « Signer ») : noté, l'administrateur bannit une tablette inconnue.
    PluginGestionLogger::warning('remote-sign', sprintf(
        'device_checkin : nouvelle tablette enregistrée, n° %s, nom « %s », compte #%d (%s), IP %s. À bannir dans la configuration si elle est inconnue.',
        PluginGestionRemoteSign::neutral($serial), PluginGestionRemoteSign::neutral((string)$insertName), (int)($auth['user_id'] ?? 0),
        PluginGestionRemoteSign::neutral((string)($auth['tech_login'] ?? '')), PluginGestionRemoteSign::neutral($clientIp)));
    dc_jexit(200, [
        'ok'        => true,
        'status'    => 'active',
        'device_id' => $deviceId,
        'serial'    => $serial,
        'ip'        => $clientIp,
        'name'      => $insertName,
        'message'   => 'registered',
    ]);
} else {
    // ── Appareil connu ────────────────────────────────────────────────────────
    $row      = $DB->fetchassoc($res);
    $deviceId = (int) $row['id'];
    $status   = $row['status'];

    if ($status === 'banned') {
        dc_jexit(403, ['ok' => false, 'error' => 'device_banned', 'serial' => $serial]);
    }

    // UPDATE ip + last_seen (+ name si fourni)
    $updateData = [
        'ip'        => $clientIp,
        'last_seen' => date('Y-m-d H:i:s'),
    ];
    if ($nameProvided !== null) {
        $updateData['name'] = $nameProvided;
        if ($nameProvided !== (string)($row['name'] ?? '')) {
            PluginGestionLogger::warning('remote-sign', sprintf('device_checkin : tablette %s renommée « %s » (avant « %s »), compte #%d.',
                PluginGestionRemoteSign::neutral($serial), PluginGestionRemoteSign::neutral($nameProvided),
                PluginGestionRemoteSign::neutral((string)($row['name'] ?? '')), (int)($auth['user_id'] ?? 0)));
        }
    }

    $DB->update($table, $updateData, ['id' => $deviceId]);

    dc_jexit(200, [
        'ok'        => true,
        'status'    => 'active',
        'device_id' => $deviceId,
        'serial'    => $serial,
        'ip'        => $clientIp,
        'name'      => $nameProvided ?? $row['name'],
        'message'   => 'updated',
    ]);
}
