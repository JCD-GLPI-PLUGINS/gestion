<?php
// view_pdf.php - Version sécurisée SANS exposition du token valide

// IMPORTANT : Définir NOLOGIN avant includes si on a un token
$token = is_string($_GET['token'] ?? null) ? trim($_GET['token']) : ''; // tableau (token[]=) : ignoré
if (!empty($token)) {
    define('NOLOGIN', 1);
    define('NOHEADER', 1);
}

include('../../../inc/includes.php');

if (!isset($_GET['id'])) {
    http_response_code(400);
    exit("Missing document ID");
}

$id = is_string($_GET['id']) ? trim($_GET['id']) : ''; // tableau (id[]=) : refusé plus bas, sans avertissement PHP
// Numéro de bon Sage (BL206743, BC123456…) : lettres, chiffres, « _ » et « - » seulement.
// L'id est ajouté à l'URL de l'API Sage : ni « / », ni « . », ni « ? » qui changeraient la ressource demandée.
if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/D', $id)) {
    http_response_code(400);
    exit("Invalid document ID");
}

// Fonction pour générer/valider les tokens temporaires
// Secret : celui de l'émetteur des jetons (_plugin_gestion_pdf_secret, setup.php), seule source pour
// générer et vérifier. Absent : chaîne vide, et aucun jeton n'est accepté.
function _pdf_preview_secret() {
    return function_exists('_plugin_gestion_pdf_secret') ? (string)_plugin_gestion_pdf_secret() : '';
}
function generateTempToken($doc_id, $secret_key = null) {
    if ($secret_key === null || $secret_key === 'GLPI_PDF_SECRET_2024') $secret_key = _pdf_preview_secret();
    $today = date('Y-m-d');
    return hash('sha256', $doc_id . $today . $secret_key);
}

function validateTempToken($doc_id, $provided_token, $secret_key = null) {
    if ($secret_key === null || $secret_key === 'GLPI_PDF_SECRET_2024') $secret_key = _pdf_preview_secret();
    if (empty($provided_token) || empty($doc_id) || $secret_key === '') {
        return false;
    }
    
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    
    // Valider avec la date d'aujourd'hui
    $valid_today = hash('sha256', $doc_id . $today . $secret_key);
    
    // Valider avec la date d'hier (pour gérer le changement de jour)
    $valid_yesterday = hash('sha256', $doc_id . $yesterday . $secret_key);
    
    return hash_equals($valid_today, $provided_token) || hash_equals($valid_yesterday, $provided_token);
}

/**
 * Lignes du bon $doc_id dans glpi_plugin_gestion_surveys (plusieurs possibles).
 * Le numéro Sage (BL206743) se retrouve dans bl_number, dans url_bl (bons Sage : le numéro seul)
 * ou dans bl (nom du PDF : « BL206743 », « BL206743.pdf », « BL206743_Nom_du_client »).
 */
function _pdf_preview_bl_rows(string $doc_id): array {
    global $DB;
    $table = 'glpi_plugin_gestion_surveys';
    if (!$DB->tableExists($table)) {
        return [];
    }
    // Même identification que le reste du plugin (dédoublonnage) : « BL306001-x » ou « bl306001_ » désignent
    // le bon BL306001 et passent donc par le contrôle d'entité de ce bon.
    $number = function_exists('pluginGestionBlNumber')
        ? pluginGestionBlNumber($doc_id)
        : (preg_match('/^(B[LC])(\d+)/i', $doc_id, $m) ? strtoupper($m[1]) . $m[2] : '');
    $or = [
        ['url_bl' => $doc_id],
        ['bl' => ['LIKE', $doc_id . '%']], // « _ » est un joker de LIKE : le tri exact est fait plus bas
    ];
    if ($number !== '') {
        $or[] = ['bl_number' => $number];
    }
    $rows = [];
    foreach ($DB->request([
        'SELECT' => ['id', 'tickets_id', 'entities_id', 'bl', 'bl_number', 'url_bl'],
        'FROM'   => $table,
        'WHERE'  => ['OR' => $or],
    ]) as $row) {
        $bl = (string)($row['bl'] ?? '');
        if (($number !== '' && strcasecmp((string)($row['bl_number'] ?? ''), $number) === 0)
            || strcasecmp((string)($row['url_bl'] ?? ''), $doc_id) === 0
            || strcasecmp($bl, $doc_id) === 0
            || strcasecmp($bl, $doc_id . '.pdf') === 0
            || stripos($bl, $doc_id . '_') === 0) {
            $rows[] = $row;
        }
    }
    return $rows;
}

// Vérifier l'authentification
$authenticated = false;

if (!empty($token)) {
    // Mode token temporaire (pour tablettes)
    if (validateTempToken($id, $token)) {
        $authenticated = true;
    } else {
        // SÉCURITÉ : NE JAMAIS exposer le token valide
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode([
            'error' => 'Access denied',
            'message' => 'Invalid or expired authentication token'
        ]);
        exit;
    }
} else {
    // Mode session normale (pour utilisateurs connectés)
    try {
        Session::checkLoginUser();
        $authenticated = true;
    } catch (Exception $e) {
        // Si pas de token ET pas de session, rediriger vers login
        $redirect_url = urlencode($_SERVER['REQUEST_URI']);
        // Fichier charge depuis une methode de GLPI : sans « global », $CFG_GLPI etait vide ici
        // et la redirection partait toujours vers /glpi, meme quand GLPI est installe ailleurs.
        global $CFG_GLPI;
        $root_doc = rtrim((string)($CFG_GLPI['root_doc'] ?? '/glpi'), '/');
        header("Location: " . $root_doc . "/front/login.php?redirect=" . $redirect_url);
        exit;
    }

    // Connecté ne suffit pas : un compte Self-Service lirait n'importe quel bon par son numéro.
    // Mêmes droits que les écrans qui affichent les bons : liste « Gestion » ou onglet « Signature BL » du ticket.
    if (!Session::haveRight('plugin_gestion_survey', READ) && !Session::haveRight('plugin_gestion_sign', READ)) {
        if (class_exists('PluginGestionLogger')) {
            PluginGestionLogger::warning('view_pdf', sprintf('Aperçu du bon %s refusé : utilisateur #%d sans droit Gestion.', $id, (int)Session::getLoginUserID()));
        }
        throw new \Glpi\Exception\Http\AccessDeniedHttpException();
    }

    // Le droit ne suffit pas non plus : il faut voir le bon. Sinon un technicien ouvrirait le bon d'un autre client
    // en tapant son numéro.
    // - Bon enregistré dans GLPI : au moins une de ses lignes accessible, même règle que la fenêtre de signature
    //   (PluginGestionCri::canAccessBl : ticket lié lisible, ou entité du bon dans les entités actives).
    // - Bon encore inconnu de GLPI (aperçu d'un bon Sage avant son enregistrement) : réservé à qui peut enregistrer
    //   des bons (liste « Gestion » : Créer ou Modifier ; onglet du ticket « Ajout de documents à signer » : Modifier).
    $pdf_rows = _pdf_preview_bl_rows($id);
    if ($pdf_rows !== []) {
        $pdf_allowed = false;
        foreach ($pdf_rows as $pdf_row) {
            if (PluginGestionCri::canAccessBl($pdf_row)) {
                $pdf_allowed = true;
                break;
            }
        }
        $pdf_reason = 'bon hors de ses entités';
    } else {
        $pdf_allowed = Session::haveRightsOr('plugin_gestion_survey', [CREATE, UPDATE])
            || Session::haveRight('plugin_gestion_add', UPDATE);
        $pdf_reason = "bon inconnu de GLPI, sans droit d'enregistrer des bons";
    }
    if (!$pdf_allowed) {
        if (class_exists('PluginGestionLogger')) {
            PluginGestionLogger::warning('view_pdf', sprintf('Aperçu du bon %s refusé : utilisateur #%d, %s.', $id, (int)Session::getLoginUserID(), $pdf_reason));
        }
        throw new \Glpi\Exception\Http\AccessDeniedHttpException();
    }
}

if (!$authenticated) {
    http_response_code(401);
    exit("Authentication required");
}

// À ce point, on est authentifié - inclure les dépendances
try {
    require_once PLUGIN_GESTION_DIR.'/front/SageApi.php';
    
    // Vérifier que la fonction existe
    if (!function_exists('streamDocument')) {
        http_response_code(500);
        exit("Function streamDocument not found");
    }
    
    // streamDocument() doit simplement afficher le PDF avec les bons headers
    streamDocument($id);
    
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error loading document: ' . $e->getMessage()]);
    exit;
}

// OPTIONNEL : Ajouter une protection anti-brute force
// function rateLimitCheck($ip) {
//     // Implémenter un système de limitation de tentatives par IP
//     // Par exemple : max 10 tentatives par minute
//     return true;
// }
