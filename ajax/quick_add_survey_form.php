<?php
PluginGestionHub::checkModule('bl'); // module coupé dans les réglages : page refusée
// plugins/gestion/ajax/quick_add_survey_form.php
// Enregistre un bon depuis la fenêtre « Signature BL » de la liste, le bouton Scanner / Rechercher de l'accueil et le
// lien BL du planning (réponse JSON). Mêmes règles que l'ajout par la fiche d'un nouveau bon (front/survey.form.php).

include('../../../inc/includes.php');
header('Content-Type: application/json; charset=UTF-8');

require_once PLUGIN_GESTION_DIR . '/front/SageApi.php';

global $DB, $CFG_GLPI;

function json_end(int $status, array $payload): void {
   if (!headers_sent()) {
      header('Content-Type: application/json; charset=UTF-8');
   }
   http_response_code($status);
   echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
   exit;
}

/**
 * Refus : réponse JSON habituelle ({ok: false, error}), ligne dans plugin-gestion.log (valeur envoyée neutralisée).
 */
function pluginGestionQuickAddRefuse(int $status, string $error, string $detail): void {
   PluginGestionLogger::warning('quick_add', sprintf('Ajout rapide de bon refusé (%s), utilisateur #%d.',
      preg_replace('/[\x00-\x1F\x7F]/', '?', mb_substr($detail, 0, 200)), (int)Session::getLoginUserID()));
   json_end($status, ['ok' => false, 'error' => $error]);
}

try {
   Session::checkLoginUser();
   Session::checkCSRF($_POST, true);

   // Même droit que les boutons qui appellent cette page (fenêtre « Signature BL » de front/survey.php : Créer ;
   // Scanner / Rechercher : PluginGestionScanSearch::existsInSage) et que l'ajout par la fiche.
   if (!Session::haveRightsOr('plugin_gestion_survey', [CREATE, UPDATE])) {
      pluginGestionQuickAddRefuse(403, 'access_denied', 'droit Gestion Créer ou Mettre à jour absent');
   }

   // Chaînes seulement : un paramètre envoyé en tableau vaut vide.
   $str = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
   $save       = $str('save');
   $filename   = $str('filename');
   $folder     = $str('folder');
   $signed     = (int)$str('signed');
   $search_pdf = $str('search_pdf');
   $tickets_id  = max(0, (int)$str('tickets_id'));
   $entities_id = (int)$str('entities_id');
   $localDir    = '_plugins/gestion/Documents';

   if ($save === '' || $filename === '' || $folder === '') {
      json_end(422, ['ok' => false, 'error' => 'missing_fields']);
   }

   // Jamais de bon signé par ce chemin : la liste annonce « signé » un bon déjà signé, il n'y a rien à enregistrer.
   if ($signed === 1) {
      json_end(409, ['ok' => false, 'error' => 'Ce BL est déjà signé.']);
   }

   if ($save !== 'Local' && $save !== 'Sage') {
      pluginGestionQuickAddRefuse(400, 'unknown_source', 'source « ' . $save . ' »');
   }

   // Ticket donné : il doit être modifiable par l'utilisateur, et le bon prend son entité.
   if ($tickets_id > 0) {
      $bl_ticket = new Ticket();
      if (!$bl_ticket->can($tickets_id, UPDATE)) {
         pluginGestionQuickAddRefuse(403, 'access_denied', 'ticket #' . $tickets_id . ' non modifiable');
      }
      $entities_id = (int)$bl_ticket->fields['entities_id'];
   } else if ($entities_id > 0) {
      // Entité choisie par l'appelant : une des entités actives de l'utilisateur.
      if (!Session::haveAccessToEntity($entities_id)) {
         pluginGestionQuickAddRefuse(403, 'access_denied', 'entité #' . $entities_id);
      }
   } else {
      // Aucune entité envoyée (0, cas des trois appelants) : l'entité active de l'utilisateur, plus la racine.
      $entities_id = (int)Session::getActiveEntity();
   }

   $tracker            = null;
   $relatedInvoiceToBL = null;
   $doc_url            = '';
   $NewDoc             = 0;

   if ($save === 'Sage') {
      $searchKey = $search_pdf !== '' ? $search_pdf : $folder;
      // Numéro de bon Sage seulement (BL206743…), même format que SageApi.php et view_pdf.php.
      if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/D', $searchKey)) {
         pluginGestionQuickAddRefuse(422, 'Numéro de bon Sage invalide.', 'bon Sage « ' . $searchKey . ' »');
      }
      try {
         $fields = parseDocument($searchKey);
      } catch (Throwable $e) {
         // Bon absent de Sage, Sage injoignable ou PDF illisible : rien n'est enregistré.
         pluginGestionQuickAddRefuse(422, sprintf('Document Sage %s introuvable ou illisible.', $searchKey),
            'bon Sage « ' . $searchKey . ' » : ' . $e->getMessage());
      }
      $pdf_filename = !empty($fields['client'])
         ? $searchKey . '_' . str_replace(' ', '_', (string)$fields['client'])
         : $searchKey;
      $pdf_filename = sanitizeBLFilename($pdf_filename);
      $pdf_folder   = $searchKey; // comme la liste : le dossier d'un bon de Sage est son numéro
      $tracker = $fields['tracker'] ?? null;
      $relatedInvoiceToBL = $fields['relatedInvoiceToBL'] ?? null;
   } else {
      // Le chemin devient celui du Document GLPI créé : seulement un PDF du dossier des bons, comme dans la liste
      // (ajax/ajax_search_pdf.php ; sous Windows, elle renvoie des « \ »). Ni « .. », ni chemin absolu, ni sous-dossier.
      $folder = str_replace('\\', '/', $folder);
      if (rtrim($folder, '/') !== $localDir || strpbrk($filename, '/\\') !== false
          || str_contains($filename, '..') || preg_match('/[\x00-\x1F\x7F]/', $filename)
          || strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'pdf'
          || !is_file(GLPI_DOC_DIR . '/' . $localDir . '/' . $filename)) {
         pluginGestionQuickAddRefuse(422, 'Seul un PDF du dossier des bons (_plugins/gestion/Documents) peut être ajouté.',
            'bon local « ' . $folder . $filename . ' »');
      }
      $pdf_filename = $filename;
      $pdf_folder   = $localDir . '/';
   }

   $bl_esc = $DB->escape($pdf_filename);
   // Dedoublonnage par NUMERO de BL (insensible casse/suffixe/nom client).
   $bl_number = pluginGestionBlNumber($pdf_filename);
   if ($bl_number !== '') {
      $bl_number_esc = $DB->escape($bl_number);
      $check = $DB->doQuery("SELECT id, signed, tickets_id, entities_id FROM `glpi_plugin_gestion_surveys` WHERE bl_number = '$bl_number_esc' LIMIT 1");
   } else {
      $check = $DB->doQuery("SELECT id, signed, tickets_id, entities_id FROM `glpi_plugin_gestion_surveys` WHERE bl = '$bl_esc' LIMIT 1");
   }
   if ($check && $DB->numrows($check) === 1) {
      $row = $DB->fetchassoc($check);
      // Bon déjà connu : seulement s'il est accessible (son ticket lisible, ou à défaut son entité), comme dans
      // « Lier des documents ». Ni son id ni son ticket pour le bon d'un autre client.
      if (!PluginGestionCri::canAccessBl($row)) {
         pluginGestionQuickAddRefuse(409, 'Ce BL est déjà enregistré pour un ticket ou un client auquel vous n\'avez pas accès.',
            'bon « ' . $pdf_filename . ' » déjà enregistré (#' . (int)$row['id'] . ')');
      }
      if ((int)($row['signed'] ?? 0) === 1) {
         json_end(409, ['ok' => false, 'error' => 'Ce BL est déjà signé.']);
      }
      json_end(200, [
         'ok' => true,
         'exists' => true,
         'id' => (int)$row['id'],
         'tickets_id' => (int)($row['tickets_id'] ?? 0),
         'bl' => $pdf_filename
      ]);
   }

   if ($save === 'Sage') {
      $doc_url = function_exists('plugin_gestion_build_view_pdf_url')
         ? plugin_gestion_build_view_pdf_url($pdf_folder, true)
         : (rtrim((string)($CFG_GLPI['url_base'] ?? ''), '/') . '/' . trim((string)PLUGIN_GESTION_NOTFULL_WEBDIR, '/') . '/view_pdf.php?id=' . rawurlencode($pdf_folder));
   } else {
      // Le Document du bon vit dans l'entité du bon (celle de son ticket, sinon l'entité contrôlée plus haut), jamais
      // récursif : en racine récursive, tout profil ayant le droit Documents voyait tous les bons.
      $input = [
         'name'        => addslashes(str_replace("?", chr(176), $pdf_filename)),
         'filename'    => addslashes($pdf_filename),
         'filepath'    => addslashes($pdf_folder . $pdf_filename),
         'mime'        => 'application/pdf',
         'users_id'    => Session::getLoginUserID(),
         'entities_id' => $entities_id,
         'tickets_id'  => 0,
         'is_recursive'=> 0
      ];
      $NewDoc = (new Document())->add($input);
      if (!$NewDoc) {
         json_end(500, ['ok' => false, 'error' => 'document_add_failed']);
      }
      // GLPI 11 blackliste filepath/sha1sum dans Document::add => reecriture directe.
      pluginGestionFixDocumentFile((int)$NewDoc, $pdf_folder . $pdf_filename);
      $doc_url = 'document.send.php?docid=' . $NewDoc;
   }

   $relatedInvoiceSql = ($relatedInvoiceToBL !== null && $relatedInvoiceToBL !== '') ? "'" . $DB->escape($relatedInvoiceToBL) . "'" : "NULL";
   $trackerSql = ($tracker !== null && $tracker !== '') ? "'" . $DB->escape((string)$tracker) . "'" : 'NULL';
   $bl_number_sql = ($bl_number !== '') ? "'" . $DB->escape($bl_number) . "'" : "NULL";
   $sql = "INSERT INTO `glpi_plugin_gestion_surveys`
           (`tickets_id`, `entities_id`, `tracker`, `relatedInvoiceToBL`, `url_bl`, `bl`, `bl_number`, `signed`, `doc_id`, `doc_url`, `save`, `date_creation`, `doc_date`)
           VALUES (" . (int)$tickets_id . ",
                   " . (int)$entities_id . ",
                   " . $trackerSql . ",
                   " . $relatedInvoiceSql . ",
                   '" . $DB->escape($pdf_folder) . "',
                   '" . $bl_esc . "',
                   $bl_number_sql,
                   0,
                   " . (int)$NewDoc . ",
                   '" . $DB->escape($doc_url) . "',
                   '" . $DB->escape($save) . "',
                   NOW(),
                   NULL)";

   if (!$DB->doQuery($sql)) {
      json_end(500, ['ok' => false, 'error' => 'db_insert_failed', 'db_error' => $DB->error()]);
   }

   $newSurveyId = (int)$DB->insertId();
   if ($newSurveyId > 0) {
      json_end(200, [
         'ok' => true,
         'id' => $newSurveyId,
         'tickets_id' => (int)$tickets_id,
         'bl' => $pdf_filename
      ]);
   }

   $id_res = $DB->doQuery("SELECT id FROM `glpi_plugin_gestion_surveys` WHERE bl = '$bl_esc' LIMIT 1");
   if ($id_res && $DB->numrows($id_res) === 1) {
      $row = $DB->fetchassoc($id_res);
      json_end(200, [
         'ok' => true,
         'id' => (int)$row['id'],
         'tickets_id' => (int)$tickets_id,
         'bl' => $pdf_filename
      ]);
   }

   json_end(500, ['ok' => false, 'error' => 'db_select_failed']);
} catch (Throwable $e) {
   json_end(500, ['ok' => false, 'error' => 'server_error', 'message' => $e->getMessage()]);
}
