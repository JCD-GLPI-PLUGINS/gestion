<?php
/**
 * plugins/gestion/ajax/request_poll.php
 * Côté PC : interroge le statut d'une demande de signature (terminée ou non).
 *
 * Contrôles (1.8.9) : les mêmes que create_remote_signature.php (utilisateur dans « Utilisateurs GLPI autorisés à
 * déclencher », ticket lisible ; sinon 403 `remote_not_authorized` ou `ticket_access_denied`). Seule une demande
 * créée ou reprise par la session de l'utilisateur est relue (PluginGestionRemoteSign::rememberedRequest) : jamais
 * une signature directe de la tablette (device_direct_sign), ni la demande d'une autre session ou d'une autre
 * tablette. Sans demande de la session : {ok:true, ready:false, none:true}, le poste continue d'attendre.
 *
 * 1.8.9 : module « Bons de livraison » coupé : 403 JSON `module_disabled` (ready:false), comme
 * create_remote_signature.php — et non plus le module « Signature à distance » (signature par mail, autre
 * fonction). Signature déportée coupée (RemoteSignatureOn) : 503 `remote_signature_disabled`, inchangé.
 *
 * 1.8.9 : chaque refus ou erreur porte une phrase en français (champ `message`), affichée telle quelle dans la
 * ligne d'état de la carte « Signature déportée » (avant : « HTTP 503: {"ok":false,…} »). Codes `error` et statuts
 * HTTP inchangés.
 *
 * @since 1.7.0_alpha1 — Suppression colonnes device_id / device_token
 *                       (remplacées par device_serial).
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/inc/includes.php';
@ini_set('display_errors', '0');

global $DB, $CFG_GLPI;
$config = PluginGestionConfig::getInstance();

$TABLE          = 'glpi_plugin_gestion_remote_sign_requests';
$SIG_CANDIDATES = ['signature_base64', 'signature_base', 'signature_data', 'signature'];

function rp_json_end(int $status, array $payload): void
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
    }
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Refus : 403 JSON {ok: false, ready: false, error, message}, ligne WARN dans plugin-gestion.log. */
function rp_json_refuse(string $error, string $detail): void
{
    rp_json_end(403, ['ready' => false] + PluginGestionRemoteSign::refuse('request_poll', $error, $detail));
}

function rp_find_sig_col(DBmysql $DB, string $table, array $candidates): ?string
{
    foreach ($candidates as $c) {
        $res = $DB->doQuery(
            "SHOW COLUMNS FROM `" . $DB->escape($table) . "` LIKE '" . $DB->escape($c) . "'"
        );
        if ($res && $DB->numrows($res) > 0) {
            return $c;
        }
    }
    return null;
}

// Module « Bons de livraison » coupé : refus en JSON, comme create_remote_signature.php (1.8.9).
if (!PluginGestionHub::moduleOn('bl')) {
    rp_json_end(403, [
        'ok'      => false,
        'ready'   => false,
        'error'   => 'module_disabled',
        'message' => 'Le module « Bons de livraison » est coupé dans les réglages du plugin Gestion.',
    ]);
}

if (empty($config->fields['RemoteSignatureOn'])) {
    // Réponse JSON (comme create_remote_signature.php) : le poste affiche l'erreur au lieu d'attendre 8 minutes.
    rp_json_end(503, [
        'ok'      => false,
        'ready'   => false,
        'error'   => 'remote_signature_disabled',
        'message' => 'La signature déportée est désactivée dans la configuration du plugin Gestion (carte Signature déportée).',
    ]);
}

Session::checkLoginUser();

header('Content-Type: application/json; charset=UTF-8');

// ── Lecture des paramètres (GET, POST, JSON body) ────────────────────────────
$jsonData = [];
$rawInput = (string)(file_get_contents('php://input') ?: '');
if ($rawInput !== '' && str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
    $parsed = json_decode($rawInput, true);
    if (is_array($parsed)) {
        $jsonData = $parsed;
    }
}

// Un paramètre envoyé en tableau vaut vide.
$allData      = array_merge($_GET ?? [], $_POST ?? [], $jsonData);
$ticketId     = PluginGestionRemoteSign::int($allData, 'ticket_id', 'tickets_id', 'id');
// device_serial optionnel (affine la recherche si présent) ; request_id optionnel (demande précise de la session)
$deviceSerial = PluginGestionRemoteSign::str($allData, 'device_serial');
$requestId    = PluginGestionRemoteSign::int($allData, 'request_id');

// ── Droit : même condition que l'affichage de la carte « Signature déportée » ──
if (!PluginGestionRemoteSign::canTrigger()) {
    rp_json_refuse('remote_not_authorized', sprintf('ticket #%d', $ticketId));
}

if ($ticketId <= 0) {
    rp_json_end(400, [
        'ok'      => false,
        'ready'   => false,
        'error'   => 'missing_ticket_id',
        'message' => 'Numéro de ticket manquant : rechargez la page du ticket.',
    ]);
}

if (!PluginGestionRemoteSign::canReadTicket($ticketId)) {
    rp_json_refuse('ticket_access_denied', sprintf('ticket #%d, tablette %s', $ticketId, $deviceSerial));
}

// ── Demande de cette session (jamais celle d'une autre session, d'une autre tablette, ni une signature directe) ──
$rememberedId = PluginGestionRemoteSign::rememberedRequest($ticketId, $deviceSerial, $requestId);
if ($rememberedId <= 0) {
    rp_json_end(200, ['ok' => true, 'ready' => false, 'none' => true, 'status' => 'no_request']);
}

// ── Colonne signature ─────────────────────────────────────────────────────────
$sigCol = rp_find_sig_col($DB, $TABLE, $SIG_CANDIDATES);
if ($sigCol === null) {
    rp_json_end(500, [
        'ok'      => false,
        'ready'   => false,
        'error'   => 'signature_column_not_found',
        'message' => 'Table des demandes de signature incomplète (colonne de signature introuvable) : vérifiez l\'installation du plugin Gestion.',
        'table'   => $TABLE,
        'tried'   => $SIG_CANDIDATES,
    ]);
}

// ── Requête SQL ──────────────────────────────────────────────────────────────
$where = "`id` = {$rememberedId} AND `tickets_id` = {$ticketId}";
if ($deviceSerial !== '') {
    $where .= " AND `device_serial` = '" . $DB->escape($deviceSerial) . "'";
}

$sql = "SELECT `id`, `tickets_id`, `status`, `signer_name`, `signer_email`, `{$sigCol}`
        FROM `{$TABLE}`
        WHERE {$where}
        LIMIT 1";

$res = $DB->doQuery($sql);

if (!$res) {
    rp_json_end(500, [
        'ok'      => false,
        'ready'   => false,
        'error'   => 'sql_error',
        'message' => 'Erreur de base de données pendant la lecture de la demande de signature.',
    ]);
}

if ($DB->numrows($res) === 0) {
    rp_json_end(200, ['ok' => true, 'ready' => false, 'none' => true, 'status' => 'no_request']);
}

$row    = $DB->fetchassoc($res);
$status = (string)$row['status'];
$signer = (string)($row['signer_name'] ?? '');
$email  = (string)($row['signer_email'] ?? '');
$sign64 = (string)($row[$sigCol] ?? '');

$ready = ($status === 'done' && $sign64 !== '');

$response = [
    'ok'           => true,
    'ready'        => $ready,
    'status'       => $status,
    'signer_name'  => $signer,
    'signer_email' => $email,
    'none'         => false,
];

if ($ready) {
    $response['signature']        = $sign64;
    $response['signature_base64'] = $sign64;
}

rp_json_end(200, $response);
