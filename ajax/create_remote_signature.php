<?php
/**
 * plugins/gestion/ajax/create_remote_signature.php
 * Crée une demande de signature distante (PC → tablette kiosque APPAPPLETAB).
 *
 * Identification tablette : device_serial (sans token).
 * Valide dans glpi_plugin_gestion_devices (status = 'active').
 *
 * Contrôles (1.8.9) : l'utilisateur doit être dans « Utilisateurs GLPI autorisés à déclencher »
 * (RemoteSignatureUsers), comme pour voir la carte « Signature déportée » de la fenêtre de signature (Gestion ou
 * RP), et pouvoir lire le ticket. Sinon 403 `remote_not_authorized` ou `ticket_access_denied`, rien n'est créé,
 * ligne WARN dans plugin-gestion.log. La demande créée ou reprise est retenue dans la session de l'utilisateur :
 * request_poll.php ne relit qu'elle (PluginGestionRemoteSign).
 *
 * 1.8.9 : page refusée si le module « Bons de livraison » est coupé (403 JSON `module_disabled`), comme la carte
 * « Signature déportée » et les device_* de la tablette. Avant, elle demandait le module « Signature à distance »
 * (signature par mail, autre fonction) : coupé, le poste était refusé alors que la carte s'affichait. Signature
 * déportée coupée (RemoteSignatureOn) : 503 `remote_signature_disabled`, inchangé.
 *
 * 1.8.9 : chaque refus porte une phrase lisible pour le technicien (champ `message`, ou `error` déjà rédigé en
 * français), affichée telle quelle dans la ligne d'état de la carte « Signature déportée » (avant : « HTTP 503:
 * {"ok":false,…} »). Codes `error` et statuts HTTP inchangés. Erreur inattendue : 500 « Erreur serveur » avec un
 * message générique ; le texte de l'exception, renvoyé jusque-là au navigateur, ne va plus que dans
 * plugin-gestion.log.
 *
 * @since 1.7.0_alpha1 — Suppression device_id / device_token.
 */

include ('../../../inc/includes.php');
header('Content-Type: application/json; charset=UTF-8');

global $DB, $CFG_GLPI;
$config  = PluginGestionConfig::getInstance();
$rootdoc = rtrim($CFG_GLPI['root_doc'] ?? '/glpi', '/');

// Module « Bons de livraison » coupé : refus en JSON, le poste affiche la réponse (1.8.9).
if (!PluginGestionHub::moduleOn('bl')) {
    http_response_code(403);
    echo json_encode([
        'ok'      => false,
        'error'   => 'module_disabled',
        'message' => 'Le module « Bons de livraison » est coupé dans les réglages du plugin Gestion.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($config->fields['RemoteSignatureOn'])) {
    http_response_code(503);
    echo json_encode([
        'ok'      => false,
        'error'   => 'remote_signature_disabled',
        'message' => 'La signature déportée est désactivée dans la configuration du plugin Gestion (carte Signature déportée).',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Refus : réponse JSON {ok: false, error, message}, ligne WARN dans plugin-gestion.log (PluginGestionRemoteSign::refuse). */
function gestion_remote_create_refuse(int $status, string $error, string $detail): void
{
    http_response_code($status);
    echo json_encode(PluginGestionRemoteSign::refuse('create_remote_signature', $error, $detail), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    Session::checkLoginUser();
    // NOTE: Ne pas appeler Session::checkCSRF($_POST) ici.
    // En GLPI 11, le CheckCsrfListener valide déjà le token avec preserve_token=true
    // (token conservé en session pour les appels AJAX multiples).
    // Un appel manuel checkCSRF() avec preserve_token=false (défaut) consommerait
    // le token et casserait tous les appels AJAX suivants (ex: polling du statut).

    // ── Droit : même condition que l'affichage de la carte « Signature déportée » ──
    if (!PluginGestionRemoteSign::canTrigger()) {
        gestion_remote_create_refuse(403, 'remote_not_authorized', 'utilisateur hors de « Utilisateurs GLPI autorisés à déclencher »');
    }

    // ── Paramètres (un paramètre envoyé en tableau vaut vide) ────────────────
    $ticket_id      = PluginGestionRemoteSign::int($_POST, 'ticket_id');
    $device_serial  = PluginGestionRemoteSign::str($_POST, 'device_serial');
    $parameters_b64 = PluginGestionRemoteSign::str($_POST, 'parameters_b64');
    $parameters_raw = PluginGestionRemoteSign::str($_POST, 'parameters');

    // ── Validation ───────────────────────────────────────────────────────────
    if ($ticket_id <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'ID ticket manquant']);
        exit;
    }

    // Ticket lisible par l'utilisateur, comme dans la fenêtre de signature (sinon la carte n'a pas de ticket).
    if (!PluginGestionRemoteSign::canReadTicket($ticket_id)) {
        gestion_remote_create_refuse(403, 'ticket_access_denied', sprintf('ticket #%d, tablette %s', $ticket_id, $device_serial));
    }

    if ($device_serial === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Numéro de série tablette manquant']);
        exit;
    }
    if (!PluginGestionRemoteSign::validSerial($device_serial)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Numéro de série tablette invalide']);
        exit;
    }

    // Paramètres optionnels (JSON encodé en base64 ou brut)
    $parameters      = '';
    $parameters_json = null;

    if ($parameters_b64 !== '') {
        $raw = base64_decode($parameters_b64, true);
        if ($raw === false) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Paramètres (Base64) invalides']);
            exit;
        }
        $parameters = trim($raw);
    } elseif ($parameters_raw !== '') {
        $parameters = $parameters_raw;
    }

    $decoded = [];
    if ($parameters !== '') {
        $decoded = json_decode($parameters, true);
        if (!is_array($decoded)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Paramètres JSON invalides: ' . json_last_error_msg()]);
            exit;
        }
        // Supprimer base_description / base_info s'ils arrivent en legacy
        unset($decoded['base_description'], $decoded['base_info'], $decoded['base_items']);
    }
    $decoded = PluginGestionDepart::marquer($decoded);
    if ($decoded !== [] || $parameters !== '') {
        $parameters_json = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    // ── Vérifier que l'appareil existe et est actif ──────────────────────────
    $devRes = $DB->doQuery(
        "SELECT `id`, `status`, `name`
         FROM `glpi_plugin_gestion_devices`
         WHERE `serial` = '" . $DB->escape($device_serial) . "'
         LIMIT 1"
    );

    if (!$devRes || $DB->numrows($devRes) === 0) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Appareil inconnu', 'serial' => $device_serial]);
        exit;
    }

    $devRow = $DB->fetchAssoc($devRes);
    if ($devRow['status'] === 'banned') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Appareil banni', 'serial' => $device_serial]);
        exit;
    }

    // ── Contrôle départ : pas de demande tant que le PC n'est pas validé ─────
    $refus = PluginGestionDepart::refusTablette($ticket_id, $parameters_json, true);
    if ($refus !== '') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'controle_depart', 'message' => $refus], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ── Vérifier demande existante pour ce ticket + ce serial ────────────────
    $checkRes = $DB->doQuery(
        "SELECT `id`, `status`
         FROM `glpi_plugin_gestion_remote_sign_requests`
         WHERE `tickets_id` = {$ticket_id}
           AND `device_serial` = '" . $DB->escape($device_serial) . "'
           AND `status` IN ('pending', 'cancelled')
         ORDER BY `id` DESC
         LIMIT 1"
    );

    if ($checkRes && $DB->numrows($checkRes) > 0) {
        $existing = $DB->fetchAssoc($checkRes);

        if ($existing['status'] === 'pending') {
            // Le document a pu changer depuis : la tablette, et Contrôle départ, lisent celui de cette fenêtre.
            $DB->update('glpi_plugin_gestion_remote_sign_requests', ['parameters' => $parameters_json], ['id' => (int)$existing['id'], 'status' => 'pending']);
            PluginGestionRemoteSign::rememberRequest((int)$existing['id'], $ticket_id, $device_serial);
            echo json_encode([
                'ok'         => true,
                'request_id' => (int)$existing['id'],
                'message'    => 'Demande existante trouvée',
            ]);
            exit;
        }

        // Réactiver une demande annulée
        if ($existing['status'] === 'cancelled') {
            $ok = $DB->update('glpi_plugin_gestion_remote_sign_requests', [
                'status'          => 'pending',
                'date_creation'   => date('Y-m-d H:i:s'),
                'parameters'      => $parameters_json,
                'signer_name'     => null,
                'signer_email'    => null,
                'signature_base64' => null,
            ], ['id' => (int)$existing['id']]);

            if ($ok) {
                PluginGestionRemoteSign::rememberRequest((int)$existing['id'], $ticket_id, $device_serial);
                echo json_encode([
                    'ok'         => true,
                    'request_id' => (int)$existing['id'],
                    'message'    => 'Demande réactivée après refus',
                ]);
                exit;
            }
            // En cas d'erreur de mise à jour → créer une nouvelle demande ci-dessous
        }
    }

    // ── Créer une nouvelle demande ────────────────────────────────────────────
    $ok = $DB->insert('glpi_plugin_gestion_remote_sign_requests', [
        'tickets_id'    => $ticket_id,
        'device_serial' => $device_serial,
        'parameters'    => $parameters_json,
        'status'        => 'pending',
        'date_creation' => date('Y-m-d H:i:s'),
    ]);

    if ($ok) {
        $request_id = (int)$DB->insertId();
        PluginGestionRemoteSign::rememberRequest($request_id, $ticket_id, $device_serial);
        echo json_encode([
            'ok'         => true,
            'request_id' => $request_id,
            'message'    => 'Demande de signature créée',
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Erreur lors de la création de la demande']);
    }

} catch (Exception $e) {
    // Le détail de l'exception reste sur le serveur (plugin-gestion.log), jamais dans la réponse (1.8.9).
    if (class_exists('PluginGestionLogger')) {
        PluginGestionLogger::error('remote-sign', sprintf('create_remote_signature : erreur inattendue (%s : %s), utilisateur #%d.',
            get_class($e), PluginGestionRemoteSign::neutral($e->getMessage()), (int)Session::getLoginUserID()));
    }
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'error'   => 'Erreur serveur',
        'message' => 'Erreur du serveur pendant la création de la demande de signature (détail dans le journal plugin-gestion.log).',
    ], JSON_UNESCAPED_UNICODE);
}
