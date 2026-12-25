<?php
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


if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access this file directly");
}

/**
 * Class PluginGestionSurvey
 */
class PluginGestionSurvey extends CommonDBTM implements \Glpi\Search\DefaultSearchRequestInterface {

   static $rightname = "plugin_gestion_survey";

   /**
    * Titre de la fiche et des listes : le nom du fichier du bon (la table n'a pas de colonne `name`, GLPI
    * affichait « N/A »).
    */
   public static function getNameField() {
      return 'bl';
   }

   /** Colonnes de la liste tant que personne n'en a choisi : ticket, signé, date de signature, signataire,
    *  technicien, bouton de signature (préférences globales de GLPI, utilisateur 0). */
   const DEFAULT_COLUMNS = [2, 5, 7, 8, 9, 14];

   /**
    * Pose les colonnes par défaut de la liste si aucune préférence globale n'existe pour ce type : sans elles,
    * GLPI n'affiche que le nom, l'entité et la date de création. Les préférences personnelles ne bougent pas.
    */
   public static function ensureDefaultDisplay(): void {
      global $DB;

      $count = $DB->request([
         'COUNT' => 'cpt',
         'FROM'  => DisplayPreference::getTable(),
         'WHERE' => ['itemtype' => self::class, 'users_id' => 0],
      ])->current();
      if ((int)($count['cpt'] ?? 0) > 0) {
         return;
      }
      $rank = 1;
      foreach (self::DEFAULT_COLUMNS as $num) {
         $DB->insert(DisplayPreference::getTable(), [
            'itemtype'  => self::class,
            'num'       => $num,
            'rank'      => $rank++,
            'users_id'  => 0,
            'interface' => 'central',
         ]);
      }
   }

   static function getTypeName($nb = 0) {
      return _n('Bon de livraison', 'Bons de livraison', $nb, 'gestion');
   }

   /** Icône de la fiche (onglet de gauche, titre) : celle du menu « Bons de livraison ». */
   static function getIcon() {
      return 'fa-solid fa-file-signature';
   }

   /**
    * Tri par defaut de la liste (front/survey.php) : derniers BL crees en premier.
    * Option 6 = date_creation (cf. rawSearchOptions).
    */
   public static function getDefaultSearchRequest(): array {
      return [
         'sort'  => 6,
         'order' => 'DESC',
      ];
   }

   function defineTabs($options = []) {

      $ong = [];
      $this->addDefaultFormTab($ong);
      $this->addStandardTab(PluginGestionLinkeddoc::class, $ong, $options);
      $this->addStandardTab(Log::class, $ong, $options);
      return $ong;
   }

   /** Documents liés : ajouter, associer ou dissocier demande le droit de modifier les bons. */
   public function canAddItem(string $type): bool {
      if ($type === Document::class) {
         return Session::haveRight(self::$rightname, UPDATE) && $this->can((int)$this->getID(), READ);
      }
      return parent::canAddItem($type);
   }

   /** Les liens vers des documents partent avec le bon ; les documents liés, eux, restent. */
   function cleanDBonPurge() {
      $this->deleteChildrenAndRelationsFromDb([Document_Item::class]);
   }

   /**
    * PDF et document d'un bon : ils désignent le fichier lu, affiché et renvoyé par mail (doc_id : un Document GLPI ;
    * url_bl, bl et save : un fichier du serveur ou un bon de Sage ; doc_url : l'adresse téléchargée par le serveur pour
    * le renvoi par mail). Seuls les traitements du plugin les écrivent (SQL direct) : jamais par update() en session.
    */
   const FILE_FIELDS = ['doc_id', 'doc_url', 'url_bl', 'bl', 'bl_number', 'save'];

   /** Signature d'un bon (état, date, signataire, départ par transporteur) : « Documents à signer → Signer ». */
   const SIGN_FIELDS = ['signed', 'doc_date', 'users_id', 'users_ext', 'tech_ext', 'completion_type',
                        'transport_dispatched_at', 'transport_carrier', 'transport_tracking', 'transport_request_id'];

   /**
    * Ajout par add() : aucun écran du plugin ne passe par là (la fiche d'un nouveau bon, l'ajout rapide, « Lier des
    * documents » et la signature écrivent en SQL après leurs contrôles). En session utilisateur (API de GLPI), refus :
    * un bon créé ainsi échapperait à ces contrôles (fichier, numéro, entité, signature).
    */
   function prepareInputForAdd($input) {
      $input = parent::prepareInputForAdd($input);
      if (!is_array($input) || Session::getLoginUserID() === false || Session::isCron()) {
         return $input;
      }
      Session::addMessageAfterRedirect(
         __s('Un bon s\'ajoute depuis la liste Gestion (Ajouter, Signature BL), le planning ou le ticket.', 'gestion'),
         false,
         ERROR
      );
      return false;
   }

   /**
    * Modification d'un bon par update() en session utilisateur : action de masse « Modifier » de la liste et API de
    * GLPI. La fiche (front/survey.form.php) ne passe déjà que le client et le ticket.
    *
    *  - PDF et document du bon (FILE_FIELDS) : jamais modifiés ici ;
    *  - signature (SIGN_FIELDS) : seulement avec « Documents à signer → Signer » ;
    *  - les champs retirés donnent un message ; s'il ne reste rien à enregistrer, la modification est refusée ;
    *  - nouveau ticket : modifiable par l'utilisateur ; nouvelle entité : une de ses entités actives ; sinon refus.
    *
    * Les traitements du plugin (signature, migration, tâche automatique, API du plugin, rejeu hors ligne) écrivent ces
    * colonnes en SQL direct et ne passent pas par ici ; une tâche automatique (hors session) n'est pas contrôlée.
    */
   function prepareInputForUpdate($input) {
      $input = parent::prepareInputForUpdate($input);
      if (!is_array($input) || Session::getLoginUserID() === false || Session::isCron()) {
         return $input;
      }

      if (isset($input['entities_id']) && (int)$input['entities_id'] !== (int)($this->fields['entities_id'] ?? 0)
          && !Session::haveAccessToEntity((int)$input['entities_id'])) {
         Session::addMessageAfterRedirect(__s('Choisissez une de vos entités actives.', 'gestion'), false, ERROR);
         return false;
      }

      if (isset($input['tickets_id']) && (int)$input['tickets_id'] !== (int)($this->fields['tickets_id'] ?? 0)
          && (int)$input['tickets_id'] > 0 && !(new Ticket())->can((int)$input['tickets_id'], UPDATE)) {
         Session::addMessageAfterRedirect(__s('Choisissez un ticket que vous pouvez modifier.', 'gestion'), false, ERROR);
         return false;
      }

      $denied = self::FILE_FIELDS;
      if (!Session::haveRight('plugin_gestion_sign', CREATE)) {
         $denied = array_merge($denied, self::SIGN_FIELDS);
      }
      $changed = [];
      foreach (array_intersect($denied, array_keys($input)) as $field) {
         $old = $this->fields[$field] ?? null;
         if ((!is_scalar($input[$field]) && $input[$field] !== null) || (string)$input[$field] !== (string)$old) {
            $changed[] = $field;
         }
         unset($input[$field]);
      }
      if ($changed !== []) {
         if (array_intersect($changed, self::FILE_FIELDS) !== []) {
            Session::addMessageAfterRedirect(__s('Le PDF et le document d\'un bon ne se modifient pas ici.', 'gestion'), false, ERROR);
         }
         if (array_intersect($changed, self::SIGN_FIELDS) !== []) {
            Session::addMessageAfterRedirect(
               __s('La signature d\'un bon ne se modifie qu\'avec le droit « Documents à signer → Signer ».', 'gestion'),
               false,
               ERROR
            );
         }
         // Rien d'autre à enregistrer : refus (l'action de masse compte le bon en échec).
         if (array_filter(array_keys($input), static fn($k) => $k !== 'id' && !str_starts_with((string)$k, '_')) === []) {
            return false;
         }
      }

      // Contrôle départ : « Signé = Oui » vaut signature. Le même envoi peut changer le ticket : l'ancien et le nouveau comptent.
      if ((int)($input['signed'] ?? 0) === 1 && (int)($this->fields['signed'] ?? 0) === 0) {
         $decision = PluginGestionDepart::avantSignature([$this->fields], 0, false, null, (int)($input['tickets_id'] ?? 0));
         if (!$decision['autorise'] || $decision['avertissement']) {
            Session::addMessageAfterRedirect(
               htmlescape(sprintf(__('Bon %1$s : %2$s', 'gestion'), PluginGestionDepart::numero($this->fields), $decision['message'])),
               false,
               $decision['autorise'] ? WARNING : ERROR
            );
         }
         if (!$decision['autorise']) {
            return false;
         }
      }

      return $input;
   }

   /** « Signé = Oui » à la main : les PC du bon sont partis. */
   function post_updateItem($history = true) {
      parent::post_updateItem($history);
      if (in_array('signed', $this->updates, true) && (int)$this->fields['signed'] === 1
          && Session::getLoginUserID() !== false && !Session::isCron()) {
         PluginGestionDepart::enregistrerSortie([$this->fields], 0, ['mode' => 'manuel'], (int)($this->oldvalues['tickets_id'] ?? 0));
      } elseif (in_array('tickets_id', $this->updates, true) && (int)$this->fields['tickets_id'] > 0) {
         // Bon déjà signé, donné à un ticket : rien à bloquer, mais un PC non validé se voit.
         PluginGestionDepart::archiver([$this->fields]);
      }
   }

   // ======================================================================
   //  Commentaire du bon : « Amender » tant qu'il est vide, « Corriger » ensuite
   // ======================================================================

   /**
    * Action « Corriger le commentaire » du menu Actions de la fiche.
    *
    * Ne pas la renommer en `update_…` : sur une fiche, GLPI retire toute action dont le nom contient
    * `:update` (CommonDBTM::getForbiddenSingleMassiveActions) et elle disparaîtrait sans un mot.
    */
   const ACTION_EDIT_COMMENT = 'edit_comment';

   /** Clé complète de l'action, telle que GLPI la range dans le menu. */
   private static function editCommentActionKey(): string {
      return self::class . MassiveAction::CLASS_ACTION_SEPARATOR . self::ACTION_EDIT_COMMENT;
   }

   /**
    * Ajoute « Corriger le commentaire » aux actions du type.
    *
    * L'action native « Amender le commentaire » ne sait qu'AJOUTER du texte à la suite : une faute de frappe
    * restait dans le commentaire pour toujours. Celle-ci rouvre le texte existant pour le réécrire.
    */
   function getSpecificMassiveActions($checkitem = null) {
      $actions = parent::getSpecificMassiveActions($checkitem);
      if (static::canUpdate()) {
         $actions[self::editCommentActionKey()] = "<i class='ti ti-pencil'></i>"
            . __s('Corriger le commentaire', 'gestion');
      }
      // Plusieurs bons d'un même client : un seul mail et un seul code (PluginGestionProof, envoi groupé).
      if (class_exists('PluginGestionProof') && PluginGestionProof::canMassRemote()) {
         $actions[self::class . MassiveAction::CLASS_ACTION_SEPARATOR . 'esign_remote'] = "<i class='ti ti-send'></i>"
            . __s('Faire signer à distance', 'gestion');
      }
      return $actions;
   }

   /**
    * « Supprimer un document » (action native de GLPI) : réservé au droit Purger du module, comme la suppression
    * définitive. Sans ce droit, l'action n'apparaît plus et GLPI la refuse si elle est envoyée quand même.
    */
   function getForbiddenStandardMassiveAction() {
      $forbidden = parent::getForbiddenStandardMassiveAction();
      if (!Session::haveRight(self::$rightname, PURGE)) {
         $forbidden[] = 'Document_Item' . MassiveAction::CLASS_ACTION_SEPARATOR . 'remove';
      }
      return $forbidden;
   }

   /**
    * Sur la fiche d'un bon : une seule des deux actions, selon qu'un commentaire existe.
    *
    *  - pas de commentaire : « Amender le commentaire » (native), il n'y a rien à corriger ;
    *  - commentaire présent : « Corriger le commentaire », et l'amendement natif s'efface.
    *
    * GLPI a chargé le bon (getFromDB) avant d'appeler cette méthode : `$this->fields` est celui de la fiche.
    */
   function getForbiddenSingleMassiveActions() {
      $forbidden = parent::getForbiddenSingleMassiveActions();
      if (trim((string)($this->fields['comment'] ?? '')) === '') {
         $forbidden[] = self::editCommentActionKey();
      } else {
         $forbidden[] = MassiveAction::class . MassiveAction::CLASS_ACTION_SEPARATOR . 'amend_comment';
      }
      return $forbidden;
   }

   /**
    * Depuis la liste (plusieurs bons cochés), corriger n'a pas de sens : il n'y a pas UN texte à rouvrir.
    * L'amendement natif et « Mise à jour > Commentaire » y restent disponibles.
    */
   function getForbiddenMultipleMassiveActions() {
      $forbidden = parent::getForbiddenMultipleMassiveActions();
      $forbidden[] = self::editCommentActionKey();
      return $forbidden;
   }

   /**
    * Fenêtre de « Corriger le commentaire » : le texte actuel, modifiable.
    */
   static function showMassiveActionsSubForm(MassiveAction $ma) {
      if ($ma->getAction() === 'esign_remote' && class_exists('PluginGestionProof')) {
         PluginGestionProof::blMassForm(array_keys($ma->getItems()[self::class] ?? []));
         return true;
      }
      if ($ma->getAction() !== self::ACTION_EDIT_COMMENT) {
         return parent::showMassiveActionsSubForm($ma);
      }

      $ids     = array_keys($ma->getItems()[self::class] ?? []);
      $comment = '';
      if (count($ids) === 1) {
         $survey = new self();
         if ($survey->getFromDB((int)reset($ids))) {
            $comment = (string)($survey->fields['comment'] ?? '');
         }
      }

      echo __s('Commentaire', 'gestion');
      echo "<br><br>";
      Html::textarea([
         'name'  => 'comment',
         'value' => $comment,
         'rows'  => 6,
      ]);
      echo "<br><br>";
      echo Html::submit(_x('button', 'Save'), [
         'name'  => 'massiveaction',
         'icon'  => 'ti ti-device-floppy',
         'class' => 'btn btn-sm btn-primary',
      ]);

      return true;
   }

   /**
    * Enregistre le commentaire corrigé : le texte saisi REMPLACE l'ancien (vidé, il le supprime).
    */
   static function processMassiveActionsForOneItemtype(MassiveAction $ma, CommonDBTM $item, array $ids) {
      if ($ma->getAction() === 'esign_remote' && class_exists('PluginGestionProof')) {
         PluginGestionProof::blMassProcess($ma, $item, $ids);
         return;
      }
      if ($ma->getAction() !== self::ACTION_EDIT_COMMENT) {
         parent::processMassiveActionsForOneItemtype($ma, $item, $ids);
         return;
      }

      $input   = $ma->getInput();
      $comment = trim((string)($input['comment'] ?? ''));

      foreach ($ids as $id) {
         if (!$item->getFromDB($id) || !$item->can($id, UPDATE)) {
            $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_KO);
            $ma->addMessage($item->getErrorMessage(ERROR_RIGHT));
            continue;
         }
         if ($item->update(['id' => $id, 'comment' => $comment])) {
            $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_OK);
         } else {
            $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_KO);
            $ma->addMessage($item->getErrorMessage(ERROR_ON_ACTION));
         }
      }
   }

   /**
    * @return array
    */
   function rawSearchOptions() {

      $tab = [];

      $tab[] = [
         'id'                 => 'common',
         'name'               => self::getTypeName()
      ];

      $tab[] = [
         'id'                 => '1',
         'table'              => $this->getTable(),
         'field'              => 'bl',
         'name'               => __('Name'),
         'datatype'           => 'itemlink',
         'itemlink_type'      => $this->getType(),
         'massiveaction'      => false
      ];

      $tab[] = [
         'id'                 => '2',
         'table'              => 'glpi_tickets',
         'field'              => 'id',
         'name'               => __('Tickets'),
         'datatype'           => 'dropdown',
         'massiveaction'      => false
      ];

      $tab[] = [
         'id'                 => '3',
         'table'              => 'glpi_entities',
         'field'              => 'completename',
         'name'               => __('Entity'),
         'datatype'           => 'dropdown',
         'massiveaction'      => true
      ];

      $tab[] = [
         'id'                 => '4',
         'table'              => $this->getTable(),
         'field'              => 'doc_url',
         'name'               => __('Url du document'),
         'datatype'           => 'text',
         'massiveaction'      => false // PDF du bon : écrit par les traitements du plugin seulement (FILE_FIELDS)
      ];

      $tab[] = [
         'id'                 => '5',
         'table'              => $this->getTable(),
         'field'              => 'signed',
         'name'               => __('Signé'),
         'datatype'           => 'bool',
         'massiveaction'      => true
      ];

      $tab[] = [
         'id'                 => '6',
         'table'              => $this->getTable(),
         'field'              => 'date_creation',
         'name'               => __('Date de création'),
         'datatype'           => 'date',
         'massiveaction'      => true
      ];

      $tab[] = [
         'id'                 => '7',
         'table'              => $this->getTable(),
         'field'              => 'doc_date',
         'name'               => __('Date de signature'),
         'datatype'           => 'date',
         'massiveaction'      => true
      ];

      $tab[] = [
         'id'                 => '8',
         'table'              => $this->getTable(),
         'field'              => 'users_ext',
         'name'               => __('Signataire'),
         'datatype'           => 'text',
         'massiveaction'      => false
      ];

      $tab[] = [
         'id'                 => '9',
         'table'              => 'glpi_users',
         'field'              => 'name',
         'name'               => __('Users'),
         'datatype'           => 'dropdown',
         'massiveaction'      => true
      ];

      $tab[] = [
         'id'                 => '10',
         'table'              => $this->getTable(),
         'field'              => 'tracker',
         'name'               => __('Tracker'),
         'datatype'           => 'text',
         'massiveaction'      => true
      ];

      $tab[] = [
         'id'                 => '11',
         'table'              => $this->getTable(),
         'field'              => 'relatedInvoiceToBL',
         'name'               => __('Document lié'),
         'datatype'           => 'text',
         'massiveaction'      => true
      ];

      $tab[] = [
         'id'                 => '12',
         'table'              => $this->getTable(),
         'field'              => 'paid',
         'name'               => __('Payé au comptoir'),
         'datatype'           => 'bool',
         'massiveaction'      => true
      ];

      $tab[] = [
         'id'                 => '13',
         'table'              => $this->getTable(),
         'field'              => 'comment',
         'name'               => __('Commentaire'),
         'datatype'           => 'text',
         'massiveaction'      => true
      ];

      // Colonne « Preuve » : référence de la preuve de signature, qui ouvre l'onglet « Preuve » de la fiche.
      // Rendu par plugin_gestion_giveItem() (PluginGestionProof::listCell).
      $tab[] = [
         'id'                 => '15',
         'table'              => $this->getTable(),
         'field'              => 'id',
         'name'               => __('Preuve', 'gestion'),
         'datatype'           => 'specific',
         'nosearch'           => true,
         'nosort'             => true,
         'massiveaction'      => false
      ];

      // Colonne « Signature » : bouton « Signer » (BL non signe) / coche (signe).
      // Rendu HTML par plugin_gestion_giveItem() dans hook.php (hook auto giveItem).
      $tab[] = [
         'id'                 => '14',
         'table'              => $this->getTable(),
         'field'              => 'signed',
         'name'               => __('Signature', 'gestion'),
         'datatype'           => 'specific',
         'nosearch'           => true,
         'nosort'             => true,
         'massiveaction'      => false
      ];

      return $tab;
   }

   public function Formulaire(){
      global $DB, $CFG_GLPI;
      $config = new PluginGestionConfig();

      //----------------------------------------------------------------------------------------------------------------
         if(empty($this->fields["tickets_id"]) && $config->fields['formulaire'] != 0){

            $formId = (int)$config->fields['formulaire']; // id du formulaire GLPI choisi dans la configuration
            $form  = $CFG_GLPI['root_doc']."/Form/Render/$formId";
            $FormName = $DB->doQuery("SELECT name FROM glpi_forms_forms WHERE id = $formId")->fetch_object();

            echo "<tr class='tab_bg_1'>";
            echo "<td>" . __("Création d'un formulaire")."</td>";
            echo "<td>";

               ?>
               <!-- Bouton pour ouvrir le modal -->
               <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#myModal">
                  <?php echo __('Générer un formulaire'); ?>
               </button>

               <!-- Modal Bootstrap -->
               <div class="modal fade" id="myModal" tabindex="-1" aria-labelledby="myModalLabel" aria-hidden="true">
                  <div class="modal-dialog modal-xl" style="max-width: 50%;">
                     <div class="modal-content" style="height: 90vh;">
                           <div class="modal-header">
                              <h5 class="modal-title" id="myModalLabel"><?php echo 'Formulaire - ' . (!empty($FormName->name) ? $FormName->name : ""); ?></h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                           </div>
                           <div class="modal-body p-0" style="height: calc(100% - 56px); overflow: auto;">
                              <!-- Iframe -->
                              <iframe id="iframe-content" 
                                       src=<?php echo $form; ?> 
                                       style="width: 100%; height: 99%; border: none;"></iframe>
                           </div>
                     </div>
                  </div>
               </div>

               <script>
                  function removeNavbarFromIframe(iframeId) {
                     const iframe = document.getElementById(iframeId);
                     if (iframe) {
                        iframe.onload = function () {
                           const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
                           if (iframeDoc) {
                              // Supprimer la barre de navigation (aside)
                              const navbar = iframeDoc.querySelector('aside.navbar.navbar-vertical.navbar-expand-lg.sticky-lg-top.sidebar');
                              if (navbar) {
                                 navbar.remove();
                              } else {
                              }

                              // Supprimer l'en-tête (header)
                              const header = iframeDoc.querySelector('header.navbar.d-print-none.sticky-lg-top.shadow-sm.navbar-light.navbar-expand-md');
                              if (header) {
                                 header.remove();
                              } else {
                              }
                           }
                        };
                     }
                  }
                  // Appel de la fonction
                  removeNavbarFromIframe('iframe-content');
               </script><?php
            echo "</td></tr>";
         }
      //----------------------------------------------------------------------------------------------------------------
   }

   /**
    * Print survey
    *
    * @param       $ID
    * @param array $options
    *
    * @return bool
    */
   function showForm($ID, $options = []) {
      global $DB, $CFG_GLPI;
      $config = new PluginGestionConfig();

      // Inclure les fichiers CSS et JS externes
      echo '<link rel="stylesheet" href="' . PLUGIN_GESTION_WEBDIR . '/public/css/signature_gestion.css?r=' . (defined('PLUGIN_GESTION_ASSETS_REV') ? PLUGIN_GESTION_ASSETS_REV : '1') . '">';
      // Remote signature additions
      echo '<script>
         window.GLPI_PLUG_GESTION = "' . PLUGIN_GESTION_WEBDIR . '";
      </script>';
      echo '<script src="' . PLUGIN_GESTION_WEBDIR . '/public/js/scripts_gestion.js?r=' . (defined('PLUGIN_GESTION_ASSETS_REV') ? PLUGIN_GESTION_ASSETS_REV : '1') . '" defer></script>';

      /*
       * `one_bl` : cette fiche EST celle d'un bon precis. Lui seul est precoche
       * dans le formulaire de signature (cf. ajax/cri.php) ; les autres bons du
       * meme ticket y restent visibles et cochables. Sans ce marqueur, ouvrir
       * la fiche d'un bon en aurait precoche trois.
       */
      $params = ['job'           => $ID,
                 'root_doc'      => PLUGIN_GESTION_WEBDIR,
                 'root_modal'    => 'survey-form',
                 'one_bl'        => 1];

      if (!$this->canView()) {
         return false;
      }

      $this->initForm($ID, $options);
      $this->showFormHeader($options);

      // Distinguish creation (ID 0 / empty) from an existing record.
      $isExistingSurvey = ((int)$ID > 0);

      if ($isExistingSurvey){
            echo "<tr class='tab_bg_1'>";
               echo "<td>" . __('Nom du document : ') . "</td>";
               echo "<td>";
               echo $this->fields['bl'];
               echo "</td>";  
               echo "<td>";
               $docUrl = (string)($this->fields['doc_url'] ?? '');
               if (function_exists('plugin_gestion_normalize_view_pdf_url')) {
                  $docUrl = plugin_gestion_normalize_view_pdf_url($docUrl);
               }
               if (function_exists('plugin_gestion_ensure_pdf_token')) {
                  $docUrl = plugin_gestion_ensure_pdf_token($docUrl);
               }
               echo '<a href="' . htmlescape($docUrl) . '" target="_blank"><strong>Voir le Document</strong></a>'; // Bouton pour voir le PDF en plein écran
            echo "</td></tr>";

         $this->Formulaire();

            echo "<tr class='tab_bg_1'>";
               echo "<td>" . __('Entity') . "</td>";
               echo "<td>";
               Dropdown::show('Entity', [
                  'name' => 'entities_id',
                  'value' => $this->fields["entities_id"],
                  'display_emptychoice' => 1,
                  'specific_tags' => [],
                  'itemtype' => 'Entity',
                  'displaywith' => [],
                  'emptylabel' => "-----",
                  'used' => [],
                  'toadd' => [],
                  'entity_restrict' => 0,
               ]); 
            echo "</td><td colspan='2'></td></tr>";

            echo "<tr class='tab_bg_1'>";
            echo "<td>" . __('<a href="../../../front/ticket.form.php?id='. $this->fields["tickets_id"] .'">Ticket ID : '. $this->fields["tickets_id"] .'</a>') . "</td>";
               echo "<td>";
               Dropdown::show('Ticket', [
                  'name' => 'tickets_id', // Le nom du champ
                  'value' => $this->fields["tickets_id"], // La valeur sélectionnée par défaut
                  'display_emptychoice' => 1, // Afficher un choix vide
                  'specific_tags' => [], // Éventuels attributs HTML supplémentaires
                  'itemtype' => 'Ticket', // Type d'objet à afficher
                  'displaywith' => ['id'], // Champs à afficher pour les tickets
                  'emptylabel' => "-----", // Étiquette pour l'option vide
                  'used' => [], // Filtrage des tickets déjà utilisés
                  'toadd' => [], // Liste personnalisée d'objets à ajouter
                  'entity_restrict' => 0, // Autoriser les tickets de toutes les entités
               ]);;
            echo "</td><td colspan='2'></td></tr>";

            echo "<tr class='tab_bg_1'><td></td></tr>";
            echo "<tr class='tab_bg_1'><td></td></tr>";
            echo "<tr class='tab_bg_1'><td></td></tr>";
            echo "<tr class='tab_bg_1'><td></td></tr>";
            echo "<tr class='tab_bg_1'><td></td></tr>";

         $availableEmails = [];
         $defaultEmail    = '';
         if (!empty($this->fields['tickets_id'])) {
            $ticket_id_mails = (int)$this->fields['tickets_id'];
            $sql = " SELECT GROUP_CONCAT(DISTINCT mails.email SEPARATOR ',') AS emails
                     FROM (
                        SELECT e.email
                        FROM glpi_tickets t
                        JOIN glpi_entities e ON e.id = t.entities_id
                        WHERE t.id = $ticket_id_mails
                           AND e.email IS NOT NULL
                           AND e.email <> ''

                        UNION ALL

                        SELECT ue.email
                        FROM glpi_tickets t
                        JOIN glpi_profiles_users pu ON pu.entities_id = t.entities_id
                        JOIN glpi_users u           ON u.id = pu.users_id
                        JOIN glpi_useremails ue     ON ue.users_id = u.id
                        WHERE t.id = $ticket_id_mails
                           AND u.is_deleted = 0
                           AND ue.email IS NOT NULL
                           AND ue.email <> ''
                     ) AS mails;";
            $resEmail = $DB->doQuery($sql);
            if ($resEmail) {
               $emailsObj = $resEmail->fetch_object();
               if (!empty($emailsObj->emails)) {
                  $availableEmails = array_values(array_unique(array_filter(array_map('trim', explode(',', $emailsObj->emails)))));
                  $defaultEmail    = $availableEmails[0] ?? '';
               }
            }
         }

         // Mêmes propositions que la fenêtre de signature : demandeurs du ticket ajoutés, domaines exclus retirés.
         if (class_exists('PluginGestionProof')) {
            $availableEmails = PluginGestionProof::clientEmails((int)($this->fields['tickets_id'] ?? 0), $availableEmails);
            $defaultEmail    = $availableEmails[0] ?? '';
         }

         $signed = '';
         if ($this->fields['signed'] == 1){
            $isTransportDispatch = (($this->fields['completion_type'] ?? '') === 'transport_dispatch');
            if (!$isTransportDispatch) {
               $modalId = 'gestionResendMailModal'.$ID;
            }
            echo "<tr class='tab_bg_1'>";
               echo "<td>" . ($isTransportDispatch
                  ? __('Informations sur le document <strong>Envoyé par transporteur</strong> :', 'gestion')
                  : __('Informations sur le document <strong>Signé</strong> :')) ."</td>";
               echo "<td>";
                  echo Html::submit($this->fields['bl'], [
                     'name'    => 'showCriForm',
                     'class'   => 'btn btn-secondary',
                     'onclick' => "gestion_loadCriForm('showCriForm', '$ID', " . json_encode($params) . "); return false;"
               ]);
               if (!$isTransportDispatch) {
                  echo "&nbsp;";
                  echo '<button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#'.$modalId.'">Renvoyer par mail</button>';
               }
               echo PluginGestionLinkeddoc::button($this);
            echo "</td></tr>";
            if ($isTransportDispatch) {
               $transportDetails = array_filter([
                  trim((string)($this->fields['transport_carrier'] ?? '')),
                  trim((string)($this->fields['transport_tracking'] ?? '')) !== ''
                     ? 'Suivi : ' . trim((string)$this->fields['transport_tracking']) : '',
                  trim((string)($this->fields['transport_dispatched_at'] ?? '')) !== ''
                     ? 'Départ : ' . trim((string)$this->fields['transport_dispatched_at']) : '',
                  trim((string)($this->fields['zendoc_sent_at'] ?? '')) !== ''
                     ? 'ZenDoc : ' . trim((string)$this->fields['zendoc_sent_at']) : '',
               ]);
               echo "<tr class='tab_bg_1'><td>" . __('Traçabilité transport', 'gestion') . "</td><td>"
                  . htmlescape(implode(' · ', $transportDetails)) . "</td></tr>";
            }
         }else{
            echo "<tr class='tab_bg_1'>";
               echo "<td>" . __('Informations sur le document <strong>Non signé</strong> ')."</td>";
               echo "<td>";
                  echo Html::submit($this->fields['bl'], [
                     'name'    => 'showCriForm',
                     'class'   => 'btn btn-primary',
                     'onclick' => "gestion_loadCriForm('showCriForm', '$ID', " . json_encode($params) . "); return false;"
                  ]);
                  echo PluginGestionLinkeddoc::button($this);
            echo "</td></tr>";
         }

         if(!empty($this->fields['relatedInvoiceToBL'])){
            echo "<tr class='tab_bg_1'>";
               echo "<td>" . __('Document lié : <strong>'.$this->fields['relatedInvoiceToBL'].'</strong> ')."</td>";
            echo "</tr>";
         }
         if(!empty($this->fields['comment'])){
            echo "<tr class='tab_bg_1'>";
               echo "<td>" . __('Commentaire : <strong>'.$this->fields['comment'].'</strong> ')."</td>";
            echo "</tr>";
         }
         if ($this->fields['signed'] == 1 && isset($modalId)) {
            $csrfToken = Session::getNewCSRFToken(true);
            $ajaxUrl   = rtrim($CFG_GLPI['root_doc'] ?? '/glpi', '/') . '/plugins/gestion/ajax/cri.php';
            ?>
            <div class="modal fade" id="<?php echo $modalId; ?>" tabindex="-1" aria-labelledby="<?php echo $modalId; ?>Label" aria-hidden="true">
               <div class="modal-dialog">
                  <div class="modal-content">
                     <div class="modal-header">
                        <h5 class="modal-title" id="<?php echo $modalId; ?>Label">Renvoyer le document signé</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                     </div>
                     <div class="modal-body">
                        <div id="gestion-resend-mail-form-<?php echo $ID; ?>">
                           <input type="hidden" name="_glpi_csrf_token" value="<?php echo $csrfToken; ?>">
                           <input type="hidden" name="survey_id" value="<?php echo $ID; ?>">
                           <div class="mb-3">
                              <label class="form-label">Déstinataire principal</label>
                              <input type="text" name="to" class="form-control" value="<?php echo htmlescape($defaultEmail); ?>" placeholder="email1@example.com, email2@example.com">
                              <?php if (!empty($availableEmails)) { ?>
                                 <div class="mt-2">
                                    <small class="text-muted">Suggestions :</small>
                                    <div class="mt-1" style="display:flex;flex-wrap:wrap;gap:6px;">
                                       <?php foreach ($availableEmails as $email) { ?>
                                          <button type="button" class="btn btn-light btn-sm gestion-mail-suggestion" data-target="<?php echo $modalId; ?>" data-value="<?php echo htmlescape($email); ?>"><?php echo htmlescape($email); ?></button>
                                       <?php } ?>
                                    </div>
                                 </div>
                              <?php } ?>
                           </div>
                           <div class="mb-3">
                              <label class="form-label">Copie (CC)</label>
                              <input type="text" name="cc" class="form-control" placeholder="Emails en copie, separes par des virgules">
                           </div>
                        </div>
                        <div class="text-danger gestion-send-mail-feedback" style="display:none;"></div>
                     </div>
                     <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                        <button type="button" id="gestion-send-mail-btn-<?php echo $ID; ?>" class="btn btn-primary gestion-send-mail-submit" data-target="<?php echo $modalId; ?>">Envoyer le mail</button>
                     </div>
                  </div>
               </div>
            </div>
            <?php

            $script = <<<JAVASCRIPT
               function gestionSendMail(modalId, ajaxUrl, surveyId, csrfToken) {
                  var modalEl = document.getElementById(modalId);
                  var feedback = modalEl ? modalEl.querySelector('.gestion-send-mail-feedback') : null;
                  var toInput = modalEl ? modalEl.querySelector('input[name="to"]') : null;
                  var ccInput = modalEl ? modalEl.querySelector('input[name="cc"]') : null;
                  if (!modalEl || !toInput || !ccInput) {
                     return false;
                  }

                  var hasRecipient = (toInput.value || '').trim() !== '' || (ccInput.value || '').trim() !== '';
                  if (!hasRecipient) {
                     if (feedback) {
                        feedback.className = 'text-danger gestion-send-mail-feedback';
                        feedback.style.display = 'block';
                        feedback.textContent = 'Merci de saisir au moins un destinataire.';
                     }
                     return false;
                  }

                  var btns = modalEl.querySelectorAll('.gestion-send-mail-submit');
                  btns.forEach(function(b){ b.setAttribute('disabled','disabled'); });
                  if (feedback) {
                     feedback.style.display = 'block';
                     feedback.className = 'text-muted gestion-send-mail-feedback';
                     feedback.textContent = 'Envoi en cours...';
                  }

                  var payload = new URLSearchParams();
                  payload.append('action', 'sendMail');
                  payload.append('survey_id', surveyId);
                  payload.append('to', toInput.value);
                  payload.append('cc', ccInput.value);
                  payload.append('_glpi_csrf_token', csrfToken);

                  fetch(ajaxUrl, {
                     method: 'POST',
                     credentials: 'same-origin',
                     headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-GLPI-CSRF-Token': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                     },
                     body: payload.toString()
                  }).then(function(res){
                     return res.text().then(function(text){
                        return { status: res.status, text: text };
                     });
                  }).then(function(resObj){
                     var resp = null;
                     try { resp = JSON.parse(resObj.text); } catch(e) { resp = null; }
                     if (feedback) {
                        if (resp && resp.ok) {
                           var modalInstance = null;
                           if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                              modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                           }
                           if (modalInstance) {
                              modalInstance.hide();
                           }
                           window.location.reload();
                        } else {
                           feedback.className = 'text-danger gestion-send-mail-feedback';
                           feedback.textContent = (resp && resp.message) ? resp.message : "Erreur lors de l'envoi.";
                        }
                     }
                  }).catch(function(err){
                     if (feedback) {
                        feedback.className = 'text-danger gestion-send-mail-feedback';
                        feedback.textContent = "Erreur lors de l'envoi.";
                     }
                  }).finally(function(){
                     btns.forEach(function(b){ b.removeAttribute('disabled'); });
                  });

                  return false;
               }

               (function(){
                  var ajaxUrl   = "{$ajaxUrl}";
                  var modalId   = "{$modalId}";
                  var surveyId  = "{$ID}";
                  var csrfToken = "{$csrfToken}";
                  var btnId     = "gestion-send-mail-btn-{$ID}";
                  var btn       = document.getElementById(btnId);

                  if (btn) {
                     btn.addEventListener('click', function(ev){
                        ev.preventDefault();
                        gestionSendMail(modalId, ajaxUrl, surveyId, csrfToken);
                     });
                  } else {
                  }
               })();
            JAVASCRIPT;

            echo Html::scriptBlock($script);
         }
      }else{
         $script = <<<JAVASCRIPT
            $('#search_pdf').on('select2:select', function (e) {
               const data = e.params.data;

               const filename = data.filename;
               const folder   = data.folder;
               const save   = data.save; // ici : "Local"
               const signed   = data.signed; // ici : "Local"

               // Exemple : remplir des champs cachés
               $('#pdf_filename').val(filename);
               $('#pdf_folder').val(folder);
               $('#pdf_save').val(save);
               $('#pdf_signed').val(signed);
            });
         JAVASCRIPT;  

         // Inclure le script dans la page
         echo Html::scriptBlock($script);

         echo '<input type="hidden" name="pdf_filename" id="pdf_filename">';
         echo '<input type="hidden" name="pdf_folder" id="pdf_folder">';
         echo '<input type="hidden" name="pdf_save" id="pdf_save">';
         echo '<input type="hidden" name="pdf_signed" id="pdf_signed">';

         // Dans votre survey.class.php
         echo "<tr class='tab_bg_1'>";
         echo "<td>" . __('Recherche document :') . "</td>";
         echo "<td>";
            echo '
               <div>
                  <select id="search_pdf" name="search_pdf" style="width:650px;"></select>
                  <span id="spinner" style="display:none;">
                     <img src="' . $CFG_GLPI['root_doc'] . '/pics/spinner.gif" alt="Chargement...">
                  </span>
               </div>
            ';
         echo "</td><td colspan='2'></td></tr>";

         // JavaScript amélioré pour gérer la recherche Sage
         echo '
            <script>
            $(document).ready(function() {
               $("#search_pdf").select2({
                  placeholder: "Recherche de fichier PDF...",
                  minimumInputLength: 2,
                  language: {
                     noResults: function () {
                        return "Aucun résultat : BL déjà en facture ou introuvable dans SAGE";
                     }
                  },
                  ajax: {
                     delay: 300,
                     url: "../ajax/ajax_search_pdf.php",
                     dataType: "json",
                     data: function(params) {
                        $("#spinner").show();
                        return { q: params.term };
                     },
                     processResults: function(data) {
                        $("#spinner").hide();
                        
                        // Si aucun résultat, ne rien retourner
                        if (!data || data.length === 0) {
                           return { results: [] };
                        }
                        
                        // Traitement spécial pour les résultats Sage
                        var processedResults = [];
                        
                        $.each(data, function(index, item) {
                           if (item.source === "sage") {
                              // Pour les résultats Sage, ajouter une indication visuelle
                              item.html = item.text + \' <span style="color:white;background-color:#007bff;padding:2px 6px;border-radius:4px;font-size:11px;">📄 SAGE</span>\';
                           }
                           processedResults.push(item);
                        });
                        
                        return { results: processedResults };
                     },
                     cache: true
                  },
                  templateResult: function (data) {
                     return data.html ? data.html : data.text;
                  },
                  templateSelection: function (data) {
                     return data.text;
                  },
                  escapeMarkup: function (markup) {
                     return markup;
                  },
                  // DÉSACTIVER COMPLÈTEMENT les tags - seuls les résultats de recherche sont autorisés
                  tags: false,
                  // Empêcher la création de nouvelles options
                  createTag: function (params) {
                     return null; // Ne jamais permettre la création de tags
                  }
               });
               
               // Pas de gestion spéciale de sélection - seuls les résultats réels sont autorisés
               $("#search_pdf").on("select2:select", function (e) {
                  var data = e.params.data;
                  
                  // Tous les résultats proviennent maintenant de la recherche réelle
                  // Pas de vérification supplémentaire nécessaire
               });
            });
            </script>
         ';

         $this->Formulaire();

         echo "<tr class='tab_bg_1'>";
            echo "<td>" . __('Entity') . "</td>";
            echo "<td>";
            Dropdown::show('Entity', [
               'name' => 'entities_id',
               'value' => $this->fields["entities_id"],
               'display_emptychoice' => 1,
               'specific_tags' => [],
               'itemtype' => 'Entity',
               'displaywith' => [],
               'emptylabel' => "-----",
               'used' => [],
               'toadd' => [],
               'entity_restrict' => 0,
            ]); 
         echo "</td><td colspan='2'></td></tr>";

         echo "<tr class='tab_bg_1'>";
            echo "<td>" . __('Ticket') . "</td>";
            echo "<td>";
            Dropdown::show('Ticket', [
               'name' => 'tickets_id', // Le nom du champ
               'value' => $this->fields["tickets_id"], // La valeur sélectionnée par défaut
               'display_emptychoice' => 1, // Afficher un choix vide
               'specific_tags' => [], // Éventuels attributs HTML supplémentaires
               'itemtype' => 'Ticket', // Type d'objet à afficher
               'displaywith' => ['id'], // Champs à afficher pour les tickets
               'emptylabel' => "-----", // Étiquette pour l'option vide
               'used' => [], // Filtrage des tickets déjà utilisés
               'toadd' => [], // Liste personnalisée d'objets à ajouter
               'entity_restrict' => 0, // Autoriser les tickets de toutes les entités
            ]);;
         echo "</td><td colspan='2'></td></tr>";
      }
         
      echo Html::hidden('plugin_gestion_survey_csrf_token', ['value' => Session::getNewCSRFToken(true)]);

      if (Session::haveRightsOr('plugin_gestion_survey', [CREATE, UPDATE])) {
         $this->showFormButtons($options);
      } else {
         Html::closeForm();
      }

      return true;
   }
}
