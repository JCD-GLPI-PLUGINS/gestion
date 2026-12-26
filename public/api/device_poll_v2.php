<?php
/**
 * GET /plugins/gestion/public/api/device_poll_v2.php
 *
 * Polled by APPAPPLETAB kiosk app every N seconds.
 * Returns the latest pending signature request for this device, if any.
 *
 * Identification : serial (header X-Device-Serial) + IP validation.
 * Authentification : Token GLPI v1 (App-Token + User-Token) ou v3 (Bearer OAuth).
 *
 * Response (no pending) :
 *   200 { ok:true, pending:false }
 *
 * Response (pending) :
 *   200 {
 *         ok:true, pending:true,
 *         request_id:42, ticket_id:123, status:"pending",
 *         date_creation:"2026-02-22 10:00:00",
 *         parameters: {
 *           ticket_title:"...", entity_name:"...",
 *           client_email:"...", ticket_tasks:[...]
 *         }
 *       }
 *
 * Errors :
 *   400 { ok:false, error:"missing_serial|invalid_serial" }
 *   403 { ok:false, error:"device_unknown|device_banned|missing_sign_right" }
 *   429 { ok:false, error:"rate_limited" }
 *   503 { ok:false, error:"remote_signature_disabled" }
 *
 * NOTE: Base Description / Info n'est jamais inclus dans la réponse.
 *
 * 1.8.9 : le compte doit avoir « Documents à signer → Signer » ; seule une demande dont il peut lire le ticket
 * lui est transmise (les autres restent en attente, notées une fois dans plugin-gestion.log).
 * 1.8.9 : CORS comme les autres points d'entrée du plugin (bl_prepare.php…) : origine autorisée = variable
 * d'environnement GLPI_API_CORS_ORIGIN, « * » par défaut (PluginGestionApiAuth::sendCorsHeaders) ; l'origine
 * reçue n'est plus renvoyée telle quelle.
 *
 * @package PluginGestion
 * @since   1.7.0_alpha1
 */

declare(strict_types=1);

define('NOLOGIN',        1);
define('NOHEADER',       1);
define('NOTOKENRENEWAL', 1);

require_once PLUGIN_GESTION_DIR . '/inc/apiauth.class.php';
require_once PLUGIN_GESTION_DIR . '/inc/remotesign.class.php';
PluginGestionApiAuth::requireBlModule(); // module « Bons de livraison » coupé : refus

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

// ─── CORS ────────────────────────────────────────────────────────────────────
PluginGestionApiAuth::sendCorsHeaders('GET, OPTIONS');

// ─── Helpers ─────────────────────────────────────────────────────────────────
function dp_jexit(int $code, array $payload): never
{
    if (class_exists('PluginGestionLogger')) {
        PluginGestionLogger::apiResponse($code, $payload);
    }
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function dp_client_ip(): string
{
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'] as $key) {
        $val = $_SERVER[$key] ?? '';
        if ($val !== '') {
            return trim(explode(',', $val)[0]);
        }
    }
    return '0.0.0.0';
}

// ─── Méthode ─────────────────────────────────────────────────────────────────
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    dp_jexit(405, ['ok' => false, 'error' => 'method_not_allowed']);
}

// ─── Authentification GLPI (Token v1/v3) ─────────────────────────────────────
$auth = PluginGestionApiAuth::authenticateRequest(false, true); // session temporaire : rien n'est rejoue vers GLPI
if (empty($auth['ok'])) {
    dp_jexit(
        (int)($auth['code'] ?? 401),
        ['ok' => false, 'error' => (string)($auth['error'] ?? 'auth_failed'), 'message' => (string)($auth['message'] ?? 'Authentification API invalide')]
    );
}

// ─── Compte de la tablette : « Documents à signer → Signer » (1.8.9) ─────────
$denied = PluginGestionRemoteSign::deviceAccountDenied('device_poll_v2');
if ($denied !== null) {
    dp_jexit(403, $denied);
}

// ─── Feature flag ─────────────────────────────────────────────────────────────
global $DB, $CFG_GLPI;
$config = PluginGestionConfig::getInstance();
if (empty($config->fields['RemoteSignatureOn'])) {
    dp_jexit(503, ['ok' => false, 'error' => 'remote_signature_disabled']);
}

// ─── Serial ──────────────────────────────────────────────────────────────────
$allHeaders = function_exists('getallheaders') ? getallheaders() : [];
$headersCi  = [];
foreach ($allHeaders as $k => $v) {
    $headersCi[strtolower($k)] = $v;
}

$serial    = trim($headersCi['x-device-serial'] ?? '');
$clientIp  = dp_client_ip();

if ($serial === '') {
    dp_jexit(400, ['ok' => false, 'error' => 'missing_serial']);
}
if (!PluginGestionRemoteSign::validSerial($serial)) {
    dp_jexit(400, PluginGestionRemoteSign::refuse('device_poll_v2', 'invalid_serial', 'n° de série ' . $serial));
}

// ─── Rate limiting : max 1 poll / 3s par serial ──────────────────────────────
if (function_exists('apcu_fetch')) {
    $rateKey = 'gestion_poll_' . md5($serial);
    if (apcu_fetch($rateKey) !== false) {
        dp_jexit(429, ['ok' => false, 'error' => 'rate_limited']);
    }
    apcu_store($rateKey, 1, 3);
}

// ─── Validation device ───────────────────────────────────────────────────────
$devTable = 'glpi_plugin_gestion_devices';
$esc      = fn(string $v): string => $DB->escape($v);

$devRes = $DB->doQuery(
    "SELECT `id`, `status`, `ip`
     FROM `$devTable`
     WHERE `serial` = '" . $esc($serial) . "'
     LIMIT 1"
);

if (!$devRes || $DB->numrows($devRes) === 0) {
    dp_jexit(403, ['ok' => false, 'error' => 'device_unknown', 'serial' => $serial]);
}

$devRow = $DB->fetchassoc($devRes);

if ($devRow['status'] === 'banned') {
    dp_jexit(403, ['ok' => false, 'error' => 'device_banned', 'serial' => $serial]);
}

// Mise à jour de l'IP et last_seen (si IP changée ou >60s depuis dernier poll)
$DB->update($devTable, [
    'ip'        => $clientIp,
    'last_seen' => date('Y-m-d H:i:s'),
], ['id' => (int) $devRow['id']]);

// ─── Chercher requête en attente ─────────────────────────────────────────────
$reqTable = 'glpi_plugin_gestion_remote_sign_requests';
$sql = "SELECT `id`, `tickets_id`, `status`, `parameters`, `date_creation`
        FROM `$reqTable`
        WHERE `device_serial` = '" . $esc($serial) . "'
          AND `status` = 'pending'
        ORDER BY `id` DESC
        LIMIT 20";

$reqRes = $DB->doQuery($sql);

// 1.8.9 : la plus récente des demandes dont le compte de la tablette peut lire le ticket. Les autres ne lui sont
// pas transmises (paramètres du ticket et du client compris) ; chacune est notée une fois dans plugin-gestion.log.
$row = null;
if ($reqRes) {
    while ($candidate = $DB->fetchassoc($reqRes)) {
        if (PluginGestionRemoteSign::canReadTicket((int)$candidate['tickets_id'])) {
            // Contrôle départ : la demande attend sur le poste tant que le PC n'est pas validé, la tablette ne l'ouvre pas.
            if (PluginGestionDepart::refusTablette((int)$candidate['tickets_id'], $candidate['parameters'], false) !== '') {
                continue;
            }
            $row = $candidate;
            break;
        }
        PluginGestionRemoteSign::noteHiddenRequest((int)$candidate['id'], (int)$candidate['tickets_id'], $serial);
    }
}

if ($row === null) {
    dp_jexit(200, ['ok' => true, 'pending' => false]);
}

// Décoder les paramètres JSON
// NOTE: Base Description / Info jamais inclus
$parameters = null;
if (!empty($row['parameters'])) {
    $decoded = json_decode($row['parameters'], true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        // Supprimer toute clé relative à base_description / base_info si présente par legacy
        // Bons et atelier : pour Contrôle départ, la tablette n'en a pas l'usage.
        unset($decoded['base_description'], $decoded['base_info'], $decoded['base_items'], $decoded['bl_ids'], $decoded['cd_atelier'], $decoded['cd_par_atelier']);
        $parameters = $decoded;
    }
}

dp_jexit(200, [
    'ok'            => true,
    'pending'       => true,
    'request_id'    => (int) $row['id'],
    'ticket_id'     => (int) $row['tickets_id'],
    'status'        => $row['status'],
    'parameters'    => $parameters,
    'date_creation' => $row['date_creation'],
]);
