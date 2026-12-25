<?php
PluginGestionHub::checkModule('bl'); // module coupé dans les réglages : page refusée
include ('../../../inc/includes.php');

use Glpi\Event;

// Lier / délier des bons : droit « Ajout » de Gestion en modification, celui du bouton de l'onglet du ticket.
Session::checkRight('plugin_gestion_add', UPDATE);
global $DB, $CFG_GLPI;
$doc = new Document();

require_once PLUGIN_GESTION_DIR.'/front/SageApi.php';

$config = new PluginGestionConfig();

// Vérifier que le formulaire a été soumis
if (isset($_POST['save_selection']) && isset($_POST['tickets_id'])) {
    $ticketId = (int) $_POST['tickets_id'];
    // ... et le droit de modifier ce ticket-là (entité comprise) : sinon on déliait les bons de n'importe quel ticket.
    if (!(new Ticket())->can($ticketId, UPDATE)) {
        throw new \Glpi\Exception\Http\AccessDeniedHttpException();
    }

    // Récupérer l'ID de l'entité associée au ticket
    $entityResult = $DB->doQuery("SELECT entities_id FROM glpi_tickets WHERE id = $ticketId")->fetch_object();
    $entityId = $entityResult->entities_id;
    
    $selected_items = isset($_POST['groups_id']) ? array_filter((array)$_POST['groups_id'], 'is_string') : [];
    // Mode Local : dossier des bons proposé par la liste de l'onglet du ticket (front/charger_dropdown.php)
    $localDir = '_plugins/gestion/Documents';

    // Récupérer les éléments déjà en base
    $current_items = [];
    $result = $DB->doQuery("SELECT url_bl, bl FROM glpi_plugin_gestion_surveys WHERE tickets_id = $ticketId AND signed = 0");
    while ($data = $result->fetch_assoc()) {
        $current_items[] = $data['url_bl'].'/'.$data['bl'];
    }

    // Identifier les éléments à ajouter et à supprimer
    $items_to_add = array_diff($selected_items, $current_items);
    $items_to_remove = array_diff($current_items, $selected_items);

    // Initialiser le drapeau de succès
    $success = true;

    // Enregistre un bon par une requête préparée de GLPI (DBmysql::prepare() + executeStatement(), ce que fait
    // $DB->insert() en GLPI 12) : les valeurs ne passent jamais dans le texte SQL. Le tracker, lu dans le PDF de Sage,
    // y était écrit tel quel : une apostrophe cassait la requête (erreur 500), un antislash disparaissait, et un PDF
    // piégé pouvait écrire d'autres colonnes ou une autre ligne. date_creation = NOW() de la base et doc_date NULL,
    // comme avant. Échec (tracker de plus de 255 caractères, doublon…) : une ligne dans plugin-gestion.log et false,
    // au lieu d'une erreur 500 qui arrêtait l'enregistrement des bons suivants.
    $insertSurvey = static function (array $columns, array $values, string $item) use ($DB, $ticketId): bool {
        $sql = 'INSERT INTO `glpi_plugin_gestion_surveys` (`' . implode('`, `', $columns) . '`, `date_creation`, `doc_date`)'
             . ' VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ', NOW(), NULL)';
        try {
            $DB->executeStatement($DB->prepare($sql), $values);
            return true;
        } catch (\Throwable $e) {
            PluginGestionLogger::warning('ticket.form', sprintf('Ticket #%d : bon « %s » non enregistré (%s), utilisateur #%d.',
                $ticketId, preg_replace('/[\x00-\x1F\x7F]/', '?', mb_substr($item, 0, 200)),
                preg_replace('/[\x00-\x1F\x7F]/', '?', mb_substr($e->getMessage(), 0, 200)), (int)Session::getLoginUserID()));
            return false;
        }
    };

    // Ajouter les nouveaux éléments
    foreach ($items_to_add as $item) {
        $fileExiste = false;
        $save = null;
        $relatedInvoiceToBL = null;

        if ($config->mode() == 1){
            $save = 'Sage';
            try {
                $fields = parseDocument($item);
            } catch (Throwable $e) {
                // Bon absent de Sage, Sage injoignable ou PDF illisible : ce bon est ignoré, au lieu d'une erreur 500.
                PluginGestionLogger::warning('ticket.form', sprintf('Ticket #%d : bon Sage « %s » ignoré (%s), utilisateur #%d.',
                    $ticketId, preg_replace('/[\x00-\x1F\x7F]/', '?', mb_substr($item, 0, 200)),
                    preg_replace('/[\x00-\x1F\x7F]/', '?', mb_substr($e->getMessage(), 0, 200)), (int)Session::getLoginUserID()));
                Session::addMessageAfterRedirect(htmlescape(sprintf(__('Document Sage %s introuvable ou illisible.', 'gestion'), $item)), false, ERROR);
                $success = false;
                continue;
            }
            $file_path = sanitizeBLFilename($item.'_'.str_replace(' ', '_', (string)($fields['client'] ?? '')));
            $fileUrl = function_exists('plugin_gestion_build_view_pdf_url')
                ? plugin_gestion_build_view_pdf_url($item, true)
                : (rtrim((string)($CFG_GLPI['url_base'] ?? ''), '/') . '/' . trim((string)PLUGIN_GESTION_NOTFULL_WEBDIR, '/') . "/view_pdf.php?id=" . rawurlencode($item));
            $itemUrl = $item;
            $tracker = $fields['tracker'];
            $relatedInvoiceToBL = $fields['relatedInvoiceToBL'] ?? null;
        }
        if ($config->mode() == 2){
            $save = 'Local';
            // La valeur devient le chemin du Document GLPI créé plus bas : seulement « <dossier des bons>/<fichier>.pdf »,
            // comme dans la liste proposée. Ni « .. », ni chemin absolu, ni sous-dossier.
            $localName = str_starts_with($item, $localDir . '/') ? substr($item, strlen($localDir) + 1) : '';
            if ($localName === '' || strpbrk($localName, "/\\\0") !== false || str_contains($localName, '..')
                || pathinfo($localName, PATHINFO_EXTENSION) !== 'pdf') {
                PluginGestionLogger::warning('ticket.form', sprintf('Ticket #%d : bon local « %s » ignoré (hors du dossier %s), utilisateur #%d.',
                    $ticketId, preg_replace('/[\x00-\x1F\x7F]/', '?', mb_substr($item, 0, 200)), $localDir, (int)Session::getLoginUserID()));
                continue;
            }
            $file_path = $item;
             
            if (file_exists($file_path)) $fileExiste = true;
            $tracker = null;
        }

        if ($file_path) {
            // Expression régulière pour extraire les deux parties
            $pattern = '#^(.*)/(.*)$#';

            // Vérification et extraction
            if (preg_match($pattern, $item, $matches)) {
                $itemUrl = $matches[1]; // xxx/zzzz ou xxx/xxxx/zzzz
                $item = $matches[2]; // zzzz

                if (!str_ends_with($item, '.pdf')) {
                    $item .= '.pdf';
                }
            }    
            
            // Dedoublonnage par NUMERO de BL (insensible casse/suffixe/source).
            $bl_number = pluginGestionBlNumber($item);
            if ($bl_number !== ''){
                $existedoc = $DB->doQuery("SELECT id, tickets_id, bl, entities_id FROM `glpi_plugin_gestion_surveys` WHERE bl_number = '".$DB->escape($bl_number)."'")->fetch_object();
            }elseif ($config->mode() == 1){
                $existedoc = $DB->doQuery("SELECT id, tickets_id, bl, entities_id FROM `glpi_plugin_gestion_surveys` WHERE url_bl = '".$DB->escape($item)."'")->fetch_object(); // Récupérer les informations du document
            }else{
                $existedoc = $DB->doQuery("SELECT id, tickets_id, bl, entities_id FROM `glpi_plugin_gestion_surveys` WHERE bl = '".$DB->escape($item)."'")->fetch_object(); // Récupérer les informations du document
            }
            if(empty($existedoc->bl)){
                // Mêmes valeurs qu'avant : numéro de bon et devis vides = NULL, tracker absent = '' (pas NULL).
                $blNumberParam = ($bl_number !== '') ? $bl_number : null;
                $relatedParam  = ($relatedInvoiceToBL !== null && $relatedInvoiceToBL !== '') ? (string)$relatedInvoiceToBL : null;
                if ($config->mode() == 1){
                    if (!$insertSurvey(
                        ['tickets_id', 'entities_id', 'url_bl', 'bl', 'bl_number', 'doc_url', 'relatedInvoiceToBL', 'tracker', 'save'],
                        [$ticketId, (int)$entityId, (string)$itemUrl, (string)$file_path, $blNumberParam, (string)$fileUrl,
                         $relatedParam, (string)$tracker, (string)$save],
                        $item
                    )) {
                        Session::addMessageAfterRedirect(__("Erreur lors de l'ajout", 'gestion'), false, ERROR);
                        $success = false; // Si l'insertion échoue, mettre le drapeau de succès à false
                    }
                }
                if ($config->mode() == 2){
                    // Nouveau Document : le fichier doit exister dans le dossier des bons.
                    if (!is_file(GLPI_DOC_DIR . '/' . $localDir . '/' . $item)) {
                        PluginGestionLogger::warning('ticket.form', sprintf('Ticket #%d : bon local « %s » ignoré (fichier absent de %s), utilisateur #%d.',
                            $ticketId, preg_replace('/[\x00-\x1F\x7F]/', '?', mb_substr($item, 0, 200)), $localDir, (int)Session::getLoginUserID()));
                        continue;
                    }
                    $input = ['name'        => addslashes(str_replace("?", "°", $item)),
                            'filename'    => addslashes($item),
                            'filepath'    => addslashes($itemUrl.'/'. $item),
                            'mime'        => 'application/pdf',
                            'users_id'    => Session::getLoginUserID(),
                            'entities_id' => $entityId,
                            'tickets_id'  => $ticketId,
                            'is_recursive'=> 0]; // entité du ticket, jamais récursif (comme survey.form.php et traitement.php)

                    if($NewDoc = $doc->add($input)){
                        // GLPI 11 blackliste filepath/sha1sum dans Document::add => reecriture directe.
                        pluginGestionFixDocumentFile((int)$NewDoc, $itemUrl.'/'.$item);
                        $fileUrl = 'document.send.php?docid='.$NewDoc;
                        if (!$insertSurvey(
                            ['tickets_id', 'entities_id', 'url_bl', 'bl', 'bl_number', 'doc_id', 'doc_url', 'relatedInvoiceToBL', 'tracker', 'save'],
                            [$ticketId, (int)$entityId, (string)$itemUrl, (string)$item, $blNumberParam, (int)$NewDoc, (string)$fileUrl,
                             $relatedParam, (string)$tracker, (string)$save],
                            $item
                        )) {
                            Session::addMessageAfterRedirect(__("Erreur lors de l'ajout", 'gestion'), false, ERROR);
                            $success = false; // Si l'insertion échoue, mettre le drapeau de succès à false
                        }
                    }
                }
            }else{
                // Bon déjà connu : seulement s'il est visible de l'utilisateur (son ticket lisible ou son entité
                // accessible), sinon on rattachait à son ticket le bon d'un autre client.
                $existingVisible = PluginGestionCri::canAccessBl([
                    'tickets_id'  => (int)$existedoc->tickets_id,
                    'entities_id' => (int)$existedoc->entities_id,
                ]);
                if (!$existingVisible) {
                    // Ni le numéro du ticket ni l'entité d'un bon que l'utilisateur ne voit pas.
                    Session::addMessageAfterRedirect(htmlescape($item) . ' ' . __('déjà associé à un autre ticket', 'gestion'), false, ERROR);
                    $success = false;
                }elseif($existedoc->tickets_id == NULL){
                    // Validation des entrées numériques
                    $ticketId = intval($ticketId);

                    // Préparer la requête SQL
                    $sql = "UPDATE glpi_plugin_gestion_surveys 
                            SET tickets_id = ?, 
                                url_bl = ?,
                                tracker = ?,
                                relatedInvoiceToBL = ?
                            WHERE bl = ? OR url_bl = ?";

                    $stmt = $DB->prepare($sql);
                    if (!$stmt->execute([$ticketId, $itemUrl, $tracker, $relatedInvoiceToBL, $item, $item])) {
                        Session::addMessageAfterRedirect(__("Erreur lors de la mise a jour", 'gestion'), false, ERROR);
                        $success = false;
                    } else {
                        // Contrôle départ : bon déjà signé, rien à bloquer, mais un PC non validé se voit.
                        PluginGestionDepart::archiver(PluginGestionDepart::lignes([(int)$existedoc->id]));
                    }
                }elseif($existedoc->tickets_id != $ticketId){
                    Session::addMessageAfterRedirect(htmlescape(sprintf(__('%1$s déjà associé au ticket : %2$d', 'gestion'), $item, (int)$existedoc->tickets_id)), false, ERROR);
                    $success = false;
                }
            }

        } else {
            // Gérer le cas où le fichier n'existe pas
            Session::addMessageAfterRedirect(htmlescape(sprintf(__("Le fichier %s n'existe pas.", 'gestion'), (string)$file_path)), false, ERROR);
            $success = false;
        }

        if ($success) {
            if($config->ExtractYesNo() == 1){
                // Messages affichés en HTML : le numéro et le tracker (texte du PDF de Sage) sont échappés.
                if (!empty($tracker)){
                    Session::addMessageAfterRedirect(sprintf(__('%1$s - <strong>Tracker : %2$s</strong>', 'gestion'), htmlescape($item), htmlescape((string)$tracker)), false, INFO);
                }else{
                    $tracker = NULL;
                    Session::addMessageAfterRedirect(htmlescape(sprintf(__('%s - Aucun tracker', 'gestion'), $item)), false, WARNING);
                }
            }        
        }
    }

    //$UserId = 1;
    // Supprimer les éléments désélectionnés
    foreach ($items_to_remove as $item) {
        // Normaliser les noms des fichiers dans $current_items
        $item = basename($item);
    
        // Validation des entrées numériques
        $ticketId = intval($ticketId);

        // Préparer la requête SQL : seulement les lignes de CE ticket proposées à la liste (non signées). Sinon une
        // ligne du même nom sur le ticket d'un autre client (ancien doublon sans numéro) était déliée aussi.
        $sql = "UPDATE glpi_plugin_gestion_surveys 
                SET tickets_id = ?
                WHERE (bl = ? OR url_bl = ?) AND tickets_id = ? AND signed = 0";

        $stmt = $DB->prepare($sql);
        if (!$stmt->execute([0, $item, $item, $ticketId])){
            Session::addMessageAfterRedirect(__("Erreur de suppression des éléments", 'gestion'), true, ERROR);
        }else{
            //Event::log($UserId, "users", 5, "setup", sprintf(__('%s updates an item'), $_SESSION["glpiname"]));
        }
    }

    // Message de confirmation si tout s'est bien passé
    if ($success) {
        //Event::log($UserId, "users", 5, "setup", sprintf(__('%s updates an item'), $_SESSION["glpiname"]));
        Session::addMessageAfterRedirect(__("Les éléments ont été mis à jour avec succès.", 'gestion'), true, INFO);
    }
}

Html::back();
