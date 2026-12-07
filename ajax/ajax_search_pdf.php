<?php
PluginGestionHub::checkModule('bl'); // module coupé dans les réglages : page refusée
header('Content-Type: application/json');

include ('../../../inc/includes.php'); // Inclure les fichiers nécessaires de GLPI

// Réservé à qui consulte ou enregistre les bons (liste « Gestion », fiche d'un bon, lien BL du planning) :
// la réponse dit si un bon existe dans Sage et nomme les PDF du serveur, dossier au nom du client compris.
if (!Session::haveRightsOr('plugin_gestion_survey', [READ, CREATE, UPDATE])) {
    http_response_code(403);
    echo json_encode([]);
    exit;
}

require_once PLUGIN_GESTION_DIR.'/front/SageApi.php'; // Assurer l'import de SageApi

global $DB, $CFG_GLPI;
$config = new PluginGestionConfig();

$search = strtolower(trim((string)($_GET['q'] ?? '')));
$search = substr($search, 0, 255);
$results = [];

if ($config->SageSearch() == 1 && $config->SageOn() == 1){
    // Recherche Sage - L'API ne fait que vérifier l'existence avec l'élément complet
    // Ne proposer des suggestions QUE si le terme ressemble à un document complet
    
    $searchTerm = trim((string)($_GET['q'] ?? ''));
    
    // Vérifier que le terme ressemble à un format de document complet
    // Ex: BL123456 (au moins 2 lettres + 4 chiffres minimum)
    if (preg_match('/^[A-Za-z]{2,}[0-9]{4,}$/', $searchTerm)) {
        try {
            $httpStatus = null;
            $exists = documentExiste($searchTerm, $httpStatus);
            
            if ($exists) {
                // Document trouvé dans l'API Sage
                $results[] = [
                    'id'       => $searchTerm,
                    'text'     => $searchTerm,
                    'filename' => $searchTerm . '.pdf',
                    'folder'   => $searchTerm,
                    'save'     => 'Sage',
                    'source'   => 'sage',
                    'signed'   => 0, // Non signé par défaut pour les documents Sage
                    'html'     => $searchTerm . ' <span style="color:white;background-color:#007bff;padding:2px 6px;border-radius:4px;font-size:11px;">📄 SAGE</span>'
                ];
            }
            // Si le document n'existe pas, on n'ajoute rien aux résultats
        } catch (Exception $e) {
            // Erreur lors de la vérification, on log mais on continue
            PluginGestionLogger::warning('scanner', "Erreur verification Sage pour $searchTerm : " . $e->getMessage());
        }
    }
    // Si le format ne correspond pas à un document complet, on ne fait rien
}

if ($config->LocalSearch() == 1){
    // Local : seulement les PDF du dossier des bons, sans ses sous-dossiers. Cette liste ne sert qu'à l'ajout d'un bon
    // (fiche d'un nouveau bon, « Signature BL », lien BL du planning), qui refuse tout autre chemin (DocumentsSigned,
    // FilesTempSharePoint…) : front/survey.form.php et ajax/quick_add_survey_form.php.
    $localDir = '_plugins/gestion/Documents';
    $folder = GLPI_DOC_DIR . '/' . $localDir;
    if (strlen($search) >= 2 && is_dir($folder)) {

        $rii = new FilesystemIterator($folder, FilesystemIterator::SKIP_DOTS);

        $folders = [];
        // On récupère tous les folder_name avec params = 3 ou 2
        $res = $DB->doQuery("SELECT folder_name FROM `glpi_plugin_gestion_configsfolder` WHERE params IN (2,3)");
        if ($res) {
            while ($row = $res->fetch_object()) {
                if (!empty($row->folder_name)) {
                    $folders[] = $row->folder_name;
                }
            }
        }

        if (empty($folders)) {
            $folders[] = "DocumentsSigned";
        }

        foreach ($rii as $file) {
            if (!$file->isFile()) continue;

            if (
                stripos($file->getFilename(), $search) !== false &&
                strtolower($file->getExtension()) === 'pdf'
            ) {
                $filename = $file->getFilename();
                $relative_path = $localDir . '/' . $filename;
                $webUrl = $localDir . '/';

                // Vérification dans $webUrl
                $signed = false;
                foreach ($folders as $folder) {
                    if (stripos($webUrl, $folder) !== false) {
                        $signed = true;
                        break;
                    }
                }

                // Badge pour le statut signé/non signé
                $signedBadge = $signed
                    ? ' <span style="color:white;background-color:#28a745;padding:2px 6px;border-radius:4px;font-size:11px;">✅ SIGNÉ</span>'
                    : '';

                // Badge pour la source Local
                $localBadge = ' <span style="color:white;background-color:#6c757d;padding:2px 6px;border-radius:4px;font-size:11px;">💾 LOCAL</span>';

                $results[] = [
                    'id'       => md5($relative_path),
                    'text'     => $filename,
                    'filename' => $filename,
                    'folder'   => $webUrl,
                    'save'     => 'Local',
                    'source'   => 'local',
                    'signed'   => $signed ? 1 : 0,
                    'html'     => htmlspecialchars($filename, ENT_QUOTES) . $signedBadge . $localBadge
                ];
            }
        }
    }
}

// Trier les résultats pour mettre les résultats dans l'ordre : Sage, Local
usort($results, function($a, $b) {
    $sourceOrder = ['sage' => 1, 'local' => 2];
    
    $aOrder = isset($a['source']) && isset($sourceOrder[$a['source']]) ? $sourceOrder[$a['source']] : 999;
    $bOrder = isset($b['source']) && isset($sourceOrder[$b['source']]) ? $sourceOrder[$b['source']] : 999;
    
    return $aOrder - $bOrder;
});

// Sortie JSON finale
echo json_encode($results);
?>
