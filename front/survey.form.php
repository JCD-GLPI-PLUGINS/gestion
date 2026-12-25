<?php
PluginGestionHub::checkModule('bl'); // module coupé dans les réglages : page refusée
/*
 * @version $Id: HEADER 15930 2011-10-30 15:47:55Z tsmr $
 -------------------------------------------------------------------------
 gestion plugin for GLPI
 Copyright (C) 2016-2022 by the gestion Development Team.

 https://github.com/pluginsglpi/gestion
 -------------------------------------------------------------------------

 LICENSE

 This file is part of gestion.

 gestion is free software; you can redistribute it and/or modify
 it under the terms of the GNU General Public License as published by
 the Free Software Foundation; either version 2 of the License, or
 (at your option) any later version.

 gestion is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 GNU General Public License for more details.

 You should have received a copy of the GNU General Public License
 along with gestion. If not, see <http://www.gnu.org/licenses/>.
 --------------------------------------------------------------------------
 */
include('../../../inc/includes.php');
require_once PLUGIN_GESTION_DIR.'/front/SageApi.php';

global $DB, $CFG_GLPI;

Session::checkLoginUser();

if (!isset($_GET["id"])) {
   $_GET["id"] = "";
}

$config = new PluginGestionConfig();
$survey = new PluginGestionSurvey();
$doc = new Document();

// Garde-fou : message() est aussi definie par l'autre plugin (RP / Gestion).
// Sans ce test, charger les deux dans la meme requete provoquerait une
// erreur fatale de redeclaration.
if (!function_exists('message')) {
function message($msg, $msgtype){
    Session::addMessageAfterRedirect(
        __($msg, 'gestion'),
        true,
        $msgtype
    );
}
}

function pluginGestionSurveyCheckCSRF(array $data): void {
    if (!empty($data['plugin_gestion_survey_csrf_token'])) {
        Session::checkCSRF(['_glpi_csrf_token' => (string)$data['plugin_gestion_survey_csrf_token']], true);
        return;
    }
    Session::checkCSRF($data, true);
}

/**
 * Refus d'un ajout de bon : message clair, ligne dans plugin-gestion.log (valeur envoyée neutralisée), retour au
 * formulaire. Html::back() ne rend pas la main.
 */
function pluginGestionSurveyRefuseAdd(string $msg, string $detail): void {
    PluginGestionLogger::warning('survey.form', sprintf('Ajout de bon refusé (%s), utilisateur #%d.',
        preg_replace('/[\x00-\x1F\x7F]/', '?', mb_substr($detail, 0, 200)), (int)Session::getLoginUserID()));
    Session::addMessageAfterRedirect(__($msg, 'gestion'), false, ERROR);
    Html::back();
}

if (isset($_POST["add"])) {
   pluginGestionSurveyCheckCSRF($_POST);
   // Même droit que le bouton « Ajouter » de la fiche d'un nouveau bon (PluginGestionSurvey::showForm).
   Session::checkRightsOr('plugin_gestion_survey', [CREATE, UPDATE]);
   $valid = false;
   $NewDoc = 0;
   // Chaînes seulement : un paramètre envoyé en tableau vaut vide (sans « Array to string conversion »).
   $str = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
   $tickets_id = (int)$str('tickets_id');
   $entities_id = (int)$str('entities_id');
   $pdf_filename = $str('pdf_filename');
   $pdf_folder = $str('pdf_folder');
   $search_pdf = $str('search_pdf');
   $pdf_save = $str('pdf_save');
   $pdf_signed = (int)$str('pdf_signed');
   $tracker = null;
   $relatedInvoiceToBL = null;
   $localDir = '_plugins/gestion/Documents';

   if ($pdf_save !== 'Local' && $pdf_save !== 'Sage') {
      pluginGestionSurveyRefuseAdd('Choisissez un bon dans la liste.', 'source « ' . $pdf_save . ' »');
   }
   // Ticket donné : il doit être modifiable par l'utilisateur, et le bon prend son entité.
   if ($tickets_id > 0) {
      $bl_ticket = new Ticket();
      if (!$bl_ticket->can($tickets_id, UPDATE)) {
         throw new \Glpi\Exception\Http\AccessDeniedHttpException();
      }
      $entities_id = (int)$bl_ticket->fields['entities_id'];
   } else {
      // Sans ticket : une des entités actives de l'utilisateur.
      $tickets_id = 0;
      if (!Session::haveAccessToEntity($entities_id)) {
         pluginGestionSurveyRefuseAdd('Choisissez un ticket que vous pouvez modifier, ou une de vos entités.',
            'entité #' . $entities_id);
      }
   }
   if ($pdf_save === 'Local') {
      // Le chemin devient celui du Document GLPI créé : seulement un PDF du dossier des bons, comme dans la liste
      // (ajax/ajax_search_pdf.php ; sous Windows, elle renvoie des « \ »). Ni « .. », ni chemin absolu, ni sous-dossier.
      $pdf_folder = str_replace('\\', '/', $pdf_folder);
      if (rtrim($pdf_folder, '/') !== $localDir || $pdf_filename === '' || strpbrk($pdf_filename, '/\\') !== false
          || str_contains($pdf_filename, '..') || preg_match('/[\x00-\x1F\x7F]/', $pdf_filename)
          || strtolower(pathinfo($pdf_filename, PATHINFO_EXTENSION)) !== 'pdf'
          || !is_file(GLPI_DOC_DIR . '/' . $localDir . '/' . $pdf_filename)) {
         pluginGestionSurveyRefuseAdd('Seul un PDF du dossier des bons (_plugins/gestion/Documents) peut être ajouté.',
            'bon local « ' . $pdf_folder . $pdf_filename . ' »');
      }
      $pdf_folder = $localDir . '/';
   } else {
      // Numéro de bon Sage seulement (BL206743…), même format que SageApi.php et view_pdf.php.
      if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/D', $search_pdf)) {
         pluginGestionSurveyRefuseAdd('Numéro de bon Sage invalide.', 'bon Sage « ' . $search_pdf . ' »');
      }
      $pdf_folder = $search_pdf; // comme la liste : le dossier d'un bon de Sage est son numéro
   }
   // « Déjà signé » : seulement si la liste l'annonce (PDF d'un dossier d'archivage des bons signés, même règle que
   // ajax/ajax_search_pdf.php ; jamais pour Sage), et pour qui a « Documents à signer → Signer ». Sinon non signé.
   $listSigned = false;
   if ($pdf_save === 'Local') {
      $signedFolders = [];
      foreach ($DB->request(['SELECT' => 'folder_name', 'FROM' => 'glpi_plugin_gestion_configsfolder',
                             'WHERE' => ['params' => [2, 3]]]) as $f) {
         if (!empty($f['folder_name'])) {
            $signedFolders[] = (string)$f['folder_name'];
         }
      }
      foreach ($signedFolders ?: ['DocumentsSigned'] as $f) {
         $listSigned = $listSigned || stripos($pdf_folder, $f) !== false;
      }
   }
   $pdf_signed = ($pdf_signed === 1 && $listSigned && Session::haveRight('plugin_gestion_sign', CREATE)) ? 1 : 0;

   if ($pdf_save == 'Sage'){
      try {
         $fields = parseDocument($search_pdf);
      } catch (Throwable $e) {
         // Bon absent de Sage, Sage injoignable ou PDF illisible : message clair au lieu d'une erreur 500.
         pluginGestionSurveyRefuseAdd(sprintf('Document Sage %s introuvable ou illisible.', $search_pdf),
            'bon Sage « ' . $search_pdf . ' » : ' . $e->getMessage());
      }
      $pdf_filename = $search_pdf.'_'.str_replace(' ', '_', (string)($fields['client'] ?? ''));
      $tracker = $fields['tracker'];
      $relatedInvoiceToBL = $fields['relatedInvoiceToBL'] ?? null;
   }

   $pdf_filename_db = $DB->escape($pdf_filename);
   // Dedoublonnage par NUMERO de BL (insensible casse/suffixe/nom client).
   $bl_number = pluginGestionBlNumber($pdf_filename);
   if ($bl_number !== '') {
      $bl_number_db = $DB->escape($bl_number);
      $query = "SELECT bl, id, signed, tickets_id, entities_id FROM `glpi_plugin_gestion_surveys` WHERE bl_number = '$bl_number_db' LIMIT 1";
   } else {
      $query = "SELECT bl, id, signed, tickets_id, entities_id FROM `glpi_plugin_gestion_surveys` WHERE bl = '$pdf_filename_db' LIMIT 1";
   }
   $result = $DB->doQuery($query);

   if ($result && $result->num_rows > 0) {
      $row = $DB->fetchassoc($result);
      // Bon déjà connu : son id, son état et son lien seulement s'il est accessible (son ticket lisible, ou à défaut
      // son entité), même règle que l'ajout rapide (ajax/quick_add_survey_form.php). Rien sur le bon d'un autre client.
      if (!PluginGestionCri::canAccessBl($row)) {
         pluginGestionSurveyRefuseAdd('Ce BL est déjà enregistré pour un ticket ou un client auquel vous n\'avez pas accès.',
            'bon « ' . $pdf_filename . ' » déjà enregistré (#' . (int)$row['id'] . ')');
      }
      $etat = ((int)($row['signed'] ?? 0) === 1) ? ' (déjà signé)' : '';
      message('Document déjà existant'.$etat.' : <a href="survey.form.php?id='. $row['id'] .'">Gestion - ID '.  $row['id'] .'</a>.', WARNING);
   }else{
      if ($pdf_save == 'Local'){
         $valid = true;
         $tracker = null;
         // Le Document du bon vit dans l'entité du bon (celle de son ticket, contrôlée plus haut), jamais récursif.
         // En racine récursive, tout profil ayant le droit Documents voyait tous les bons.
         $bl_doc_entity = $entities_id;
         $input = ['name'       => addslashes(str_replace("?", "°", $pdf_filename)),
                  'filename'    => addslashes($pdf_filename),
                  'filepath'    => addslashes($pdf_folder.$pdf_filename),
                  'mime'        => 'application/pdf',
                  'users_id'    => Session::getLoginUserID(),
                  'entities_id' => $bl_doc_entity,
                  'tickets_id'  => 0,
                  'is_recursive'=> 0];

         $NewDoc = $doc->add($input);
         if ($NewDoc) {
            // GLPI 11 blackliste filepath/sha1sum dans Document::add => reecriture directe.
            pluginGestionFixDocumentFile((int)$NewDoc, $pdf_folder.$pdf_filename);
         }
         $doc_url = 'document.send.php?docid='.$NewDoc;
      }
      if ($pdf_save == 'Sage'){
         $tracker = $fields['tracker'];
         $valid = true;
         $doc_url = function_exists('plugin_gestion_build_view_pdf_url')
            ? plugin_gestion_build_view_pdf_url($search_pdf, true)
            : (rtrim((string)($CFG_GLPI['url_base'] ?? ''), '/') . '/' . trim((string)PLUGIN_GESTION_NOTFULL_WEBDIR, '/') . "/view_pdf.php?id=" . rawurlencode($search_pdf));
      }
   }
         
   if ($valid == true){
      $doc_date_sql = ((int)$pdf_signed === 1) ? "NOW()" : "NULL";
      $relatedInvoiceSql = ($relatedInvoiceToBL !== null && $relatedInvoiceToBL !== '') ? "'".$DB->escape($relatedInvoiceToBL)."'" : "NULL";
      $trackerSql = ($tracker !== null && $tracker !== '') ? "'" . $DB->escape((string)$tracker) . "'" : "NULL";
      $blNumberSql = ($bl_number !== '') ? "'" . $DB->escape($bl_number) . "'" : "NULL";
      $query= "INSERT INTO `glpi_plugin_gestion_surveys` (`tickets_id`, `entities_id`, `tracker`, `relatedInvoiceToBL`, `url_bl`, `bl`, `bl_number`, `signed`, `doc_id`, `doc_url`, `save`, `date_creation`, `doc_date`) VALUES (" . (int)$tickets_id . ", " . (int)$entities_id . ", $trackerSql, $relatedInvoiceSql, '" . $DB->escape($pdf_folder) . "', '$pdf_filename_db', $blNumberSql, " . (int)$pdf_signed . ", " . (int)$NewDoc . ", '" . $DB->escape((string)$doc_url) . "', '" . $DB->escape($pdf_save) . "', NOW(), $doc_date_sql);";
      if($DB->doQuery($query)){
         $idsurvey = (int)$DB->insertId();
         if ($idsurvey <= 0) {
            $idsurveyObj = $DB->doQuery("SELECT id FROM `glpi_plugin_gestion_surveys` WHERE bl = '$pdf_filename_db'")->fetch_object();
            $idsurvey = (int)($idsurveyObj->id ?? 0);
         }
         message('Document ajouté : <a href="survey.form.php?id='.$idsurvey.'">Gestion - ID '.$idsurvey.'</a>.', INFO);
         // Contrôle départ : ajouté déjà signé, rien à bloquer, mais un PC non validé se voit.
         PluginGestionDepart::archiver(PluginGestionDepart::lignes([$idsurvey]));
      }else{
         message("Erreur de l'ajout du document", ERROR);
      }
   }

   Html::back();

}else if (isset($_POST["purge"])) {
   pluginGestionSurveyCheckCSRF($_POST);
   $survey->check((int)$_POST['id'], PURGE);
   $survey->delete($_POST);
   $survey->redirectToList();

} else if (isset($_POST["update"])) {
   pluginGestionSurveyCheckCSRF($_POST);
   $survey->check((int)$_POST['id'], UPDATE);
   // La fiche ne modifie que le client (entité) et le ticket du bon. Signature, document, PDF et numéro ne passent
   // pas par ici. Un nouveau ticket doit être modifiable, une nouvelle entité active.
   $input = ['id' => (int)$survey->getID()];
   if (isset($_POST['tickets_id']) && (int)$_POST['tickets_id'] !== (int)$survey->fields['tickets_id']) {
      $input['tickets_id'] = max(0, (int)$_POST['tickets_id']);
      if ($input['tickets_id'] > 0 && !(new Ticket())->can($input['tickets_id'], UPDATE)) {
         throw new \Glpi\Exception\Http\AccessDeniedHttpException();
      }
   }
   if (isset($_POST['entities_id']) && (int)$_POST['entities_id'] !== (int)$survey->fields['entities_id']) {
      $input['entities_id'] = (int)$_POST['entities_id'];
      if (!Session::haveAccessToEntity($input['entities_id'])) {
         throw new \Glpi\Exception\Http\AccessDeniedHttpException();
      }
   }
   $survey->update($input);

   Html::back();

} else {
   $survey->checkGlobal(READ);
   Html::header(PluginGestionMenu::getMenuName(), '', "management", "plugingestionmenu", "gestion");
   $survey->display(['id' => (int)($_GET['id'] ?? 0)]);
   Html::footer();
}
