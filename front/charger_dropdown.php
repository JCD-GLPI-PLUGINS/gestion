<?php
PluginGestionHub::checkModule('bl'); // module coupé dans les réglages : page refusée
// Nettoyer tout output buffer existant et désactiver l'affichage des erreurs dans la sortie
while (ob_get_level() > 0) {
    ob_end_clean();
}
ini_set('display_errors', 0);
error_reporting(E_ERROR | E_WARNING);

header('Content-Type: application/json');

include ('../../../inc/includes.php'); // Inclure les fichiers nécessaires de GLPI

Session::checkLoginUser();
// Même droit que l'onglet du ticket qui appelle cette page (PluginGestionTicketConfig::showForTicket)
if (!Session::haveRightsOr('plugin_gestion_add', [READ, UPDATE])) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès refusé.']);
    exit;
}
require_once PLUGIN_GESTION_DIR.'/front/SageApi.php';

global $DB, $CFG_GLPI;

$config = new PluginGestionConfig();
$mode = (int)$config->mode();

// Vérifier si le paramètre 'ticketId' est défini dans la requête GET
if (!isset($_GET['ticketId']) || (int)$_GET['ticketId'] <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Le paramètre "ticketId" est manquant ou invalide.']);
    exit;
}

$ticketId = (int)$_GET['ticketId'];

// Le ticket doit être lisible par l'utilisateur (BL non signés du ticket renvoyés plus bas)
if (!(new Ticket())->can($ticketId, READ)) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès refusé à ce ticket.']);
    exit;
}

// Gestion de la vérification d'un document pour le mode Sage (mode == 1)
if (isset($_GET['verifyDoc']) && !empty($_GET['verifyDoc']) && $mode === 1) {
    $docId = trim((string)$_GET['verifyDoc']);
    // Numéro de bon Sage seulement (BL206743…), même format strict que SageApi.php et view_pdf.php
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/D', $docId)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Identifiant document invalide'
        ]);
        exit;
    }
    
    try {
        $httpStatus = null;
        $exists = documentExiste($docId, $httpStatus);
        
        if ($exists) {
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Document trouvé',
                'docId' => $docId,
                'httpStatus' => $httpStatus
            ]);
        } else {
            http_response_code(200);
            echo json_encode([
                'success' => false,
                'message' => 'Document non trouvé dans l\'API Sage',
                'docId' => $docId,
                'httpStatus' => $httpStatus
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la vérification: ' . $e->getMessage(),
            'docId' => $docId
        ]);
    }
    exit;
}

// Initialisation du tableau des groupes
$groups = [];
$selected_ids = [];

if ($mode === 2){
    $relativePath = '_plugins/gestion/Documents';
    // GLPI_DOC_DIR (et non GLPI_ROOT/files) : le dossier documents est configurable
    // (ex : /var/lib/glpi).
    $dir = GLPI_DOC_DIR . '/' . $relativePath;
    $groups = [];

    if (is_dir($dir)) {
        foreach (scandir($dir) as $file) {
            if (is_file($dir . '/' . $file) && pathinfo($file, PATHINFO_EXTENSION) === 'pdf') {
                $groups[$relativePath . '/' . $file] = pathinfo($file, PATHINFO_FILENAME);
            }
        }
    }
}

if ($mode === 1){
    $result = $DB->doQuery("SELECT bl FROM glpi_plugin_gestion_surveys WHERE tickets_id = " . (int)$ticketId . " AND signed = 0");
    while ($data = $result->fetch_assoc()) {
        $selected_ids[] = $data['bl'];
    }
}

// S'assurer qu'aucun contenu supplémentaire n'est envoyé
while (ob_get_level() > 0) {
    ob_end_clean();
}

// Formater la réponse JSON pour inclure 'folderPath' et 'data' dans un seul objet
http_response_code(200);
echo json_encode([
    'data' => $groups, 
    'selected_ids' => $selected_ids,
    'mode' => $mode // Ajouter le mode pour que le JavaScript sache comment gérer l'interface
]);

// S'assurer qu'aucun contenu supplémentaire n'est ajouté après
exit;

?>
