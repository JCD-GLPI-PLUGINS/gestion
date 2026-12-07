<?php
/**
 * plugins/gestion/public/api/device_direct_sign.php
 * Signature directe depuis la borne kiosque (sans demande PC préalable).
 *
 * Auth   : Token GLPI v1 (App-Token + User-Token) ou v3 (Bearer OAuth) + X-Device-Serial.
 * Méthode: POST
 * Params : type (bl|ticket), reference, signer_name, signer_email, signature_base64
 *
 * Stocke dans glpi_plugin_gestion_remote_sign_requests avec status='done'.
 * Le champ `parameters` contient un JSON {"type":..., "bl_number":...} ou
 * {"type":"ticket","ticket_id":...}.
 * Ces lignes ne sont relues par aucun écran : le poste (ajax/request_poll.php) ne relit que les demandes qu'il a
 * créées lui-même. Effacées au bout d'un jour, comme toutes les demandes.
 *
 * 1.8.9 : compte avec « Documents à signer → Signer » (403 missing_sign_right) ; type=ticket : ticket lisible par
 * le compte (403 ticket_access_denied) ; type=bl : un bon déjà enregistré doit être accessible (ticket lisible ou
 * entité du bon, 403 bl_access_denied). Référence invalide : 400 invalid_reference ; n° de série : 400 invalid_serial.
 * signer_name ramené à 191 caractères, signer_email de plus de 191 caractères ignoré (avant : erreur 500).
 * 1.8.9 : signature déportée coupée (réglage RemoteSignatureOn) : 503 remote_signature_disabled, comme
 * device_poll_v2, sans rien écrire (bl_sign, l'autre chemin de signature de l'application, est déjà refusé
 * dans ce cas).
 * 1.8.9 : CORS comme les autres points d'entrée du plugin (bl_prepare.php…) : origine autorisée = variable
 * d'environnement GLPI_API_CORS_ORIGIN, « * » par défaut (PluginGestionApiAuth::sendCorsHeaders) ; l'origine
 * reçue n'est plus renvoyée telle quelle.
 * GLPI 12 (1.8.9) : session temporaire, comme device_poll_v2 : GLPI n'enregistre plus une connexion par appel
 * (rien n'est rejoué vers une page de GLPI).
 * 1.8.9 : POST seulement, comme device_submit_v2 : toute autre méthode (GET, HEAD, PUT…) reçoit 405
 * method_not_allowed, avant l'authentification et sans rien écrire ; le préflight OPTIONS reste 204. Avant, toute
 * méthode était traitée comme un POST : authentifié et avec un corps JSON, un GET, PUT, DELETE ou PATCH enregistrait
 * la signature (201) ; sans corps, il mettait à jour last_seen de la tablette avant d'être refusé en 400.
 *
 * @since 1.7.0_alpha1
 */

declare(strict_types=1);

if (!defined('NOLOGIN'))        { define('NOLOGIN',        1); }
if (!defined('NOHEADER'))       { define('NOHEADER',       1); }
if (!defined('NOTOKENRENEWAL')) { define('NOTOKENRENEWAL', 1); }

require_once PLUGIN_GESTION_DIR . '/inc/apiauth.class.php';
require_once PLUGIN_GESTION_DIR . '/inc/remotesign.class.php';
PluginGestionApiAuth::requireBlModule(); // module « Bons de livraison » coupé : refus

global $DB;
header('Content-Type: application/json; charset=UTF-8');

// ─── CORS ─────────────────────────────────────────────────────────────────────
PluginGestionApiAuth::sendCorsHeaders('POST, OPTIONS');

// ── Helper ────────────────────────────────────────────────────────────────────

function ds_json(int $status, array $payload): void
{
    if (class_exists('PluginGestionLogger')) {
        PluginGestionLogger::apiResponse($status, $payload);
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
    }
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ds_find_sig_col(DBmysql $DB, string $table): ?string
{
    foreach (['signature_base64', 'signature_base', 'signature_data', 'signature'] as $col) {
        $res = $DB->doQuery(
            "SHOW COLUMNS FROM `" . $DB->escape($table) . "` LIKE '" . $DB->escape($col) . "'"
        );
        if ($res && $DB->numrows($res) > 0) {
            return $col;
        }
    }
    return null;
}

// ── Méthode : POST seulement (1.8.9, comme device_submit_v2) ─────────────────
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    ds_json(405, ['ok' => false, 'error' => 'method_not_allowed']);
}

// ── Authentification GLPI (Token v1/v3) ──────────────────────────────────────

$auth = PluginGestionApiAuth::authenticateRequest(false, true); // session temporaire : rien n'est rejoue vers GLPI
if (empty($auth['ok'])) {
    ds_json(
        (int)($auth['code'] ?? 401),
        ['ok' => false, 'error' => (string)($auth['error'] ?? 'auth_failed'), 'message' => (string)($auth['message'] ?? 'Authentification API invalide')]
    );
}

// ─── Compte de la tablette : « Documents à signer → Signer » (1.8.9) ─────────
$denied = PluginGestionRemoteSign::deviceAccountDenied('device_direct_sign');
if ($denied !== null) {
    ds_json(403, $denied);
}

// ─── Signature déportée coupée : refus, rien n'est écrit (1.8.9, comme device_poll_v2) ─
$config = PluginGestionConfig::getInstance();
if (empty($config->fields['RemoteSignatureOn'])) {
    ds_json(503, ['ok' => false, 'error' => 'remote_signature_disabled']);
}

// ── Auth : X-Device-Serial ────────────────────────────────────────────────────

$serial = trim((string)($_SERVER['HTTP_X_DEVICE_SERIAL'] ?? ''));
if ($serial === '') {
    ds_json(401, ['ok' => false, 'error' => 'missing_device_serial']);
}
if (!PluginGestionRemoteSign::validSerial($serial)) {
    ds_json(400, PluginGestionRemoteSign::refuse('device_direct_sign', 'invalid_serial', 'n° de série ' . $serial));
}

$devRes = $DB->doQuery(
    "SELECT `id`, `status`
     FROM `glpi_plugin_gestion_devices`
     WHERE `serial` = '" . $DB->escape($serial) . "'
     LIMIT 1"
);

if (!$devRes || $DB->numrows($devRes) === 0) {
    ds_json(403, ['ok' => false, 'error' => 'device_unknown', 'serial' => $serial]);
}

$dev = $DB->fetchAssoc($devRes);
if ($dev['status'] === 'banned') {
    ds_json(403, ['ok' => false, 'error' => 'device_banned']);
}

// ── Mise à jour last_seen ─────────────────────────────────────────────────────

$DB->update('glpi_plugin_gestion_devices', [
    'last_seen' => date('Y-m-d H:i:s'),
], ['id' => (int)$dev['id']]);

// ── Paramètres POST ───────────────────────────────────────────────────────────

// Un champ envoyé en tableau vaut vide.
$type         = PluginGestionRemoteSign::str($_POST, 'type');
$reference    = PluginGestionRemoteSign::str($_POST, 'reference');
$signerName   = PluginGestionRemoteSign::str($_POST, 'signer_name');
$signerEmail  = PluginGestionRemoteSign::str($_POST, 'signer_email');
$signatureB64 = PluginGestionRemoteSign::str($_POST, 'signature_base64', 'signature');

// Support JSON body
$rawInput = (string)(file_get_contents('php://input') ?: '');
if ($rawInput !== '' && str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
    $parsed = json_decode($rawInput, true);
    if (is_array($parsed)) {
        if ($type         === '') { $type         = PluginGestionRemoteSign::str($parsed, 'type'); }
        if ($reference    === '') { $reference    = PluginGestionRemoteSign::str($parsed, 'reference'); }
        if ($signerName   === '') { $signerName   = PluginGestionRemoteSign::str($parsed, 'signer_name'); }
        if ($signerEmail  === '') { $signerEmail  = PluginGestionRemoteSign::str($parsed, 'signer_email'); }
        if ($signatureB64 === '') { $signatureB64 = PluginGestionRemoteSign::str($parsed, 'signature_base64'); }
        if ($signatureB64 === '') { $signatureB64 = PluginGestionRemoteSign::str($parsed, 'signature'); }
    }
}

// Colonnes de 191 caractères : nom ramené à 191, adresse plus longue ignorée (avant : erreur 500).
$signerName  = PluginGestionRemoteSign::signerText($signerName);
$signerEmail = PluginGestionRemoteSign::signerText($signerEmail, true);

// ── Validation ────────────────────────────────────────────────────────────────

if (!in_array($type, ['bl', 'ticket'], true)) {
    ds_json(400, ['ok' => false, 'error' => 'invalid_type', 'accepted' => ['bl', 'ticket']]);
}
if ($reference === '') {
    ds_json(400, ['ok' => false, 'error' => 'missing_reference']);
}
if ($signerName === '') {
    ds_json(400, ['ok' => false, 'error' => 'missing_signer_name']);
}
if ($signatureB64 === '') {
    ds_json(400, ['ok' => false, 'error' => 'missing_signature']);
}

// ── Référence accessible au compte de la tablette (1.8.9) ────────────────────────
if ($type === 'ticket') {
    if (!ctype_digit($reference) || (int)$reference <= 0) {
        ds_json(400, PluginGestionRemoteSign::refuse('device_direct_sign', 'invalid_reference', 'ticket « ' . $reference . ' »'));
    }
    if (!PluginGestionRemoteSign::canReadTicket((int)$reference)) {
        ds_json(403, PluginGestionRemoteSign::refuse('device_direct_sign', 'ticket_access_denied',
            sprintf('ticket #%d, tablette %s', (int)$reference, $serial)));
    }
} else {
    if (!mb_check_encoding($reference, 'UTF-8') || mb_strlen($reference, 'UTF-8') > 190 || preg_match('/[\x00-\x1F\x7F]/', $reference)) {
        ds_json(400, PluginGestionRemoteSign::refuse('device_direct_sign', 'invalid_reference', 'bon « ' . $reference . ' »'));
    }
    // Bon déjà enregistré dans GLPI : au moins une de ses lignes doit être accessible (ticket lisible ou entité du bon).
    // Un bon encore inconnu de GLPI reste accepté, comme avant.
    $blKnown   = false;
    $blAllowed = false;
    foreach ($DB->request([
        'FROM'  => 'glpi_plugin_gestion_surveys',
        'WHERE' => ['OR' => ['bl_number' => $reference, 'url_bl' => $reference, 'bl' => $reference]],
    ]) as $blRow) {
        $blKnown = true;
        if (PluginGestionCri::canAccessBl($blRow)) {
            $blAllowed = true;
            break;
        }
    }
    if ($blKnown && !$blAllowed) {
        ds_json(403, PluginGestionRemoteSign::refuse('device_direct_sign', 'bl_access_denied',
            sprintf('bon %s, tablette %s', $reference, $serial)));
    }
}

// ── Colonne signature ─────────────────────────────────────────────────────────

$TABLE  = 'glpi_plugin_gestion_remote_sign_requests';
$sigCol = ds_find_sig_col($DB, $TABLE);
if ($sigCol === null) {
    ds_json(500, ['ok' => false, 'error' => 'signature_column_not_found']);
}

// ── Préparer les données ──────────────────────────────────────────────────────

$ticketsId = 0;

if ($type === 'bl') {
    $params = ['type' => 'bl', 'bl_number' => $reference];
} else {
    $ticketId  = (int)$reference;
    $ticketsId = $ticketId > 0 ? $ticketId : 0;
    $params    = ['type' => 'ticket', 'ticket_id' => $ticketsId];
}

$parametersJson = json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// ── Insérer dans remote_sign_requests ─────────────────────────────────────────

$ok = $DB->insert($TABLE, [
    'tickets_id'    => $ticketsId,
    'device_serial' => $serial,
    'status'        => 'done',
    'signer_name'   => $signerName,
    'signer_email'  => $signerEmail,
    $sigCol         => $signatureB64,
    'parameters'    => $parametersJson,
    'date_creation' => date('Y-m-d H:i:s'),
]);

if (!$ok) {
    ds_json(500, ['ok' => false, 'error' => 'insert_failed']);
}

ds_json(201, [
    'ok'      => true,
    'id'      => (int)$DB->insertId(),
    'message' => 'Signature directe enregistrée',
]);

