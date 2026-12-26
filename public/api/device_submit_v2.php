<?php
/**
 * POST /plugins/gestion/public/api/device_submit_v2.php
 *
 * Soumet la signature depuis l'app kiosque APPAPPLETAB.
 * Identification : serial (header X-Device-Serial) + validation IP.
 * Authentification : Token GLPI v1 (App-Token + User-Token) ou v3 (Bearer OAuth).
 *
 * Request Headers :
 *   Content-Type: application/json
 *   Authorization: Bearer <token>           (v3) OU App-Token + User-Token (v1) (obligatoire)
 *   X-Device-Serial: <serial>
 *
 * Request Body (JSON) :
 *   {
 *     "request_id":   42,             (int, obligatoire)
 *     "signer_name":  "Jean Dupont",  (string, obligatoire)
 *     "signature":    "data:image/png;base64,...",  (string, obligatoire)
 *     "signer_email": "jean@example.com"            (string, optionnel)
 *   }
 *   1.8.9 : signer_name ramené à 191 caractères, signer_email de plus de 191 caractères ignoré (avant : erreur 500).
 *
 * Responses :
 *   200 { ok:true,  status:"saved", row_id:42 }
 *   400 { ok:false, error:"missing_fields", fields:[...] }
 *   400 { ok:false, error:"invalid_serial" }
 *   403 { ok:false, error:"device_unknown|device_banned|request_not_found" }
 *   403 { ok:false, error:"missing_sign_right|ticket_access_denied" }   (1.8.9 : droit Signer, ticket lisible)
 *   409 { ok:false, error:"already_done", status:"done|cancelled" }
 *   422 { ok:false, error:"invalid_signature" }
 *   500 { ok:false, error:"db_error", detail:"..." }
 *   503 { ok:false, error:"remote_signature_disabled" }   (1.8.9 : signature déportée coupée)
 *
 * 1.8.9 : signature déportée coupée (réglage RemoteSignatureOn) : 503 remote_signature_disabled, comme
 * device_poll_v2, sans rien écrire (la demande reste en attente).
 * 1.8.9 : CORS comme les autres points d'entrée du plugin (bl_prepare.php…) : origine autorisée = variable
 * d'environnement GLPI_API_CORS_ORIGIN, « * » par défaut (PluginGestionApiAuth::sendCorsHeaders) ; l'origine
 * reçue n'est plus renvoyée telle quelle.
 * GLPI 12 (1.8.9) : session temporaire, comme device_poll_v2 : GLPI n'enregistre plus une connexion par appel
 * (rien n'est rejoué vers une page de GLPI).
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
PluginGestionApiAuth::sendCorsHeaders('POST, OPTIONS');

// ─── Helpers ─────────────────────────────────────────────────────────────────
function dsub_jexit(int $code, array $payload): never
{
    if (class_exists('PluginGestionLogger')) {
        PluginGestionLogger::apiResponse($code, $payload);
    }
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function dsub_client_ip(): string
{
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'] as $k) {
        $v = $_SERVER[$k] ?? '';
        if ($v !== '') {
            return trim(explode(',', $v)[0]);
        }
    }
    return '0.0.0.0';
}

// ─── Méthode ─────────────────────────────────────────────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    dsub_jexit(405, ['ok' => false, 'error' => 'method_not_allowed']);
}

// ─── Authentification GLPI (Token v1/v3) ─────────────────────────────────────
$auth = PluginGestionApiAuth::authenticateRequest(false, true); // session temporaire : rien n'est rejoue vers GLPI
if (empty($auth['ok'])) {
    dsub_jexit(
        (int)($auth['code'] ?? 401),
        ['ok' => false, 'error' => (string)($auth['error'] ?? 'auth_failed'), 'message' => (string)($auth['message'] ?? 'Authentification API invalide')]
    );
}

// ─── Compte de la tablette : « Documents à signer → Signer » (1.8.9) ─────────
$denied = PluginGestionRemoteSign::deviceAccountDenied('device_submit_v2');
if ($denied !== null) {
    dsub_jexit(403, $denied);
}

// ─── Signature déportée coupée : refus, rien n'est écrit (1.8.9, comme device_poll_v2) ─
$config = PluginGestionConfig::getInstance();
if (empty($config->fields['RemoteSignatureOn'])) {
    dsub_jexit(503, ['ok' => false, 'error' => 'remote_signature_disabled']);
}

global $DB;

// ─── Serial ──────────────────────────────────────────────────────────────────
$allHeaders = function_exists('getallheaders') ? getallheaders() : [];
$headersCi  = [];
foreach ($allHeaders as $k => $v) {
    $headersCi[strtolower($k)] = $v;
}

$serial   = trim($headersCi['x-device-serial'] ?? '');
$clientIp = dsub_client_ip();

if ($serial === '') {
    dsub_jexit(400, ['ok' => false, 'error' => 'missing_serial']);
}
if (!PluginGestionRemoteSign::validSerial($serial)) {
    dsub_jexit(400, PluginGestionRemoteSign::refuse('device_submit_v2', 'invalid_serial', 'n° de série ' . $serial));
}

// ─── Body JSON ───────────────────────────────────────────────────────────────
$rawBody = (string) (file_get_contents('php://input') ?: '');
$body    = [];
if ($rawBody !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $body = $decoded;
    }
}

// Champs (un champ envoyé en tableau vaut vide ; nom ramené à 191 caractères, adresse plus longue ignorée)
$requestId   = PluginGestionRemoteSign::int($body, 'request_id');
$signerName  = PluginGestionRemoteSign::signerText(PluginGestionRemoteSign::str($body, 'signer_name'));
$signerEmail = PluginGestionRemoteSign::signerText(PluginGestionRemoteSign::str($body, 'signer_email'), true);
$signature   = PluginGestionRemoteSign::str($body, 'signature');

// Champs obligatoires
$missing = [];
if ($requestId <= 0) {
    $missing[] = 'request_id';
}
if ($signerName === '') {
    $missing[] = 'signer_name';
}
if ($signature === '') {
    $missing[] = 'signature';
}
if (!empty($missing)) {
    dsub_jexit(400, ['ok' => false, 'error' => 'missing_fields', 'fields' => $missing]);
}

// Valider signature base64
if (!preg_match('#^(data:[a-z0-9+/.-]+;base64,)?[A-Za-z0-9+/=]+$#', $signature)) {
    dsub_jexit(422, ['ok' => false, 'error' => 'invalid_signature']);
}

// Extraire base64 pur
$signatureB64 = $signature;
if (preg_match('#^data:[^;]+;base64,#', $signature)) {
    $signatureB64 = substr($signature, strpos($signature, ',') + 1);
}

$esc = fn(string $v): string => $DB->escape($v);

// ─── Validation device ───────────────────────────────────────────────────────
$devRes = $DB->doQuery(
    "SELECT `id`, `status`
     FROM `glpi_plugin_gestion_devices`
     WHERE `serial` = '" . $esc($serial) . "'
     LIMIT 1"
);
if (!$devRes || $DB->numrows($devRes) === 0) {
    dsub_jexit(403, ['ok' => false, 'error' => 'device_unknown', 'serial' => $serial]);
}
$devRow = $DB->fetchassoc($devRes);
if ($devRow['status'] === 'banned') {
    dsub_jexit(403, ['ok' => false, 'error' => 'device_banned', 'serial' => $serial]);
}

// ─── Validation requête ───────────────────────────────────────────────────────
$reqTable = 'glpi_plugin_gestion_remote_sign_requests';
$reqRes = $DB->doQuery(
    "SELECT `id`, `status`, `device_serial`, `tickets_id`
     FROM `$reqTable`
     WHERE `id` = $requestId
     LIMIT 1"
);
if (!$reqRes || $DB->numrows($reqRes) === 0) {
    dsub_jexit(403, ['ok' => false, 'error' => 'request_not_found', 'request_id' => $requestId]);
}
$reqRow = $DB->fetchassoc($reqRes);

// Vérifier que la requête appartient bien à cet appareil
if ($reqRow['device_serial'] !== $serial) {
    dsub_jexit(403, ['ok' => false, 'error' => 'request_not_found', 'request_id' => $requestId]);
}

// 1.8.9 : le compte de la tablette doit pouvoir lire le ticket de la demande
if (!PluginGestionRemoteSign::canReadTicket((int)$reqRow['tickets_id'])) {
    dsub_jexit(403, PluginGestionRemoteSign::refuse('device_submit_v2', 'ticket_access_denied',
        sprintf('demande #%d, ticket #%d, tablette %s', $requestId, (int)$reqRow['tickets_id'], $serial)));
}

// Vérifier statut
if ($reqRow['status'] !== 'pending') {
    dsub_jexit(409, [
        'ok'     => false,
        'error'  => 'already_done',
        'status' => $reqRow['status'],
    ]);
}

// ─── Détecter colonne signature (compatibilité) ──────────────────────────────
$sigCol     = 'signature_base64';
$candidates = ['signature_base64', 'signature_base', 'signature_data', 'signature'];
foreach ($candidates as $candidate) {
    $chkRes = $DB->doQuery("SHOW COLUMNS FROM `$reqTable` LIKE '" . $esc($candidate) . "'");
    if ($chkRes && $DB->numrows($chkRes) > 0) {
        $sigCol = $candidate;
        break;
    }
}

// ─── UPDATE ──────────────────────────────────────────────────────────────────
$updateData = [
    'status'       => 'done',
    'signer_name'  => $signerName,
    'date_mod'     => PluginGestionProof::now(), // l'heure de la base : c'est elle qui la compare ensuite
    $sigCol        => $signatureB64,
];
if ($signerEmail !== '') {
    $updateData['signer_email'] = $signerEmail;
}

$ok = $DB->update($reqTable, $updateData, ['id' => $requestId]);
if (!$ok) {
    dsub_jexit(500, ['ok' => false, 'error' => 'db_error', 'detail' => $DB->error()]);
}

// Mise à jour last_seen device
$DB->update('glpi_plugin_gestion_devices', [
    'ip'        => $clientIp,
    'last_seen' => date('Y-m-d H:i:s'),
], ['id' => (int) $devRow['id']]);

dsub_jexit(200, [
    'ok'     => true,
    'status' => 'saved',
    'row_id' => $requestId,
]);
