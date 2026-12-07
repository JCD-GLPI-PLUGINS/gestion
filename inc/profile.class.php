<?php
if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access directly to this file");
}

class PluginGestionProfile extends Profile {

   static function getTypeName($nb = 0) {
      return _n('Right management', 'Rights management', $nb, 'gestion');
   }

   function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
      if ($item->getType() == 'Profile') {
         //return __('GESTION', 'gestion');
         return __('<span class="d-flex align-items-center"><i class="fa-solid fa-file-contract me-2"></i>GESTION</span>', "gestion");
      }
      return '';
   }

   static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
      if ($item->getType() == 'Profile') {
         $ID   = $item->getID();
         $prof = new self();

         self::addDefaultProfileInfos($ID, ['plugin_gestion_survey' => 0]);
         $prof->showForm($ID);
      }
      return true;
   }

   function showForm($profiles_id = 0, $openform = TRUE, $closeform = TRUE) {

      echo "<div class='firstbloc'>";
      if (($canedit = Session::haveRightsOr(self::$rightname, [CREATE, UPDATE, PURGE])) && $openform) {
         $profile = new Profile();
         echo "<form method='post' action='" . $profile->getFormURL() . "'>";
      }

      $profile = new Profile();
      $profile->getFromDB($profiles_id);

      // Lignes d'un module coupé dans les réglages : montrées à part, grisées, HORS du formulaire. Une case en lecture
      // seule de GLPI envoie quand même « 0 » : dans le formulaire, l'enregistrement effacerait ces droits.
      $on  = [];
      $off = [];
      foreach ($this->getAllRights() as $right) {
         if (!empty($right['module']) && class_exists('PluginGestionHub') && !PluginGestionHub::moduleOn($right['module'])) {
            $right['row_class'] = 'text-muted';
            $off[] = $right;
         } else {
            $on[] = $right;
         }
      }
      $profile->displayRightsChoiceMatrix($on, ['canedit'       => $canedit,
                                                'default_class' => 'tab_bg_2',
                                                'title'         => __('General')]);
      if ($canedit && $closeform) {
         echo "<div class='center'>";
         echo Html::hidden('id', ['value' => $profiles_id]);
         // Tous les modules coupés : aucune case à enregistrer ici.
         if ($on !== []) {
            echo Html::submit(_sx('button', 'Save'), ['name' => 'update', 'class' => 'btn btn-primary']);
         }
         echo "</div>\n";
         Html::closeForm();
      }
      echo "</div>";
      if ($off !== []) {
         $labels = [];
         foreach ($off as $right) {
            $labels[PluginGestionHub::moduleLabel($right['module'])] = true;
         }
         echo "<div class='firstbloc plugin-gestion-rights-off'>";
         echo "<div class='alert alert-secondary d-flex align-items-center mb-2'><i class='ti ti-plug-off me-2 fs-2'></i><div>"
            . htmlescape(sprintf(
               _n('Module coupé dans les réglages du plugin : %s.', 'Modules coupés dans les réglages du plugin : %s.', count($labels), 'gestion'),
               implode(', ', array_keys($labels))
            ))
            . ' ' . htmlescape(_n('Ses droits sont gardés ; ils se modifient ici quand le module est rallumé.',
               'Leurs droits sont gardés ; ils se modifient ici quand les modules sont rallumés.', count($labels), 'gestion')) . '</div></div>';
         echo "<style>.plugin-gestion-rights-off table { opacity: .55; } .plugin-gestion-rights-off input { pointer-events: none; }</style>";
         $profile->displayRightsChoiceMatrix($off, ['canedit'       => false,
                                                    'default_class' => 'tab_bg_2',
                                                    'title'         => __('Modules coupés', 'gestion')]);
         echo '</div>';
      }

      echo "<div class='text-muted small'>"
         . "<p class='mb-1'><i class='ti ti-plug me-1'></i>" . htmlescape(__("Modules (Configuration › Gestion › Activation des modules) : un module coupé disparaît partout — menu, accueil, pages, onglets et boutons du ticket, application, tâches — et ses lignes de droits sont grisées ci-dessus.", 'gestion')) . '</p>'
         . "<p class='mb-1'><b>" . htmlescape(__('Signature à distance', 'gestion')) . '</b> — '
         . htmlescape(__("Lecture : liste « Demandes envoyées », sa carte sur l'accueil et son compteur. Créer : dans la fenêtre des bons du ticket, « Faire signer à distance » (envoyer), relancer, annuler ; action de masse « Faire signer à distance » de la liste des bons. Mettre à jour : actions de masse « Relancer » et « Annuler la demande » de la liste (avec Lecture). Purger : suppression depuis la liste (avec Lecture) ; une demande en attente est d'abord annulée, une demande signée est gardée avec la preuve du document.", 'gestion')) . '</p>'
         . '</div>';
   }

   static function getAllRights($all = false) {
      $rights = [
         ['itemtype' => 'PluginGestionConfig',
            'label'    => __('Ajout de documents à signer', 'gestion'),
            'field'    => 'plugin_gestion_add',
            'module'   => 'bl',
            'rights'   => [READ    => __('Read'), UPDATE  => __('Mettre à jour / ajouter / supprimer', 'gestion')]
         ],
         ['itemtype' => 'PluginGestionConfig',
            'label'    => __('Documents à signer', 'gestion'),
            'field'    => 'plugin_gestion_sign',
            'module'   => 'bl',
            'rights'   => [READ    => __('Read'), CREATE  => __('Signer'), PURGE  => __('Purge')]
         ],
         ['itemtype' => 'PluginGestionConfig',
            'label'    => __('Tous les Documents', 'gestion'),
            'field'    => 'plugin_gestion',
            'module'   => 'bl',
            'rights'   => [READ    => __('Read')]
         ],
         ['itemtype' => 'PluginGestionSurvey',
            'label'    => __('Gestion', 'gestion'),
            'field'    => 'plugin_gestion_survey',
            'module'   => 'bl',
            'rights'   => [READ    => __('Read'), UPDATE  => __('Update'), CREATE  => __('Create'), PURGE  => __('Purge')] // 1.5.5
         ],
         // Signature à distance (PluginGestionProof) : Lecture = suivre les demandes (liste), Créer = envoyer,
         // relancer, annuler depuis le ticket, Mettre à jour = relancer et annuler en masse, Purger = la suppression
         // depuis la liste. Colonnes standard de GLPI : aucune colonne à part. Le droit est créé par le moteur de
         // signature, et donné d'office aux profils qui font déjà signer les bons.
         ['itemtype' => 'PluginGestionSurvey',
            'label'    => __('Signature à distance', 'gestion'),
            'field'    => 'plugin_gestion_esign',
            'module'   => 'remote',
            'rights'   => [READ   => __('Read'),
                           CREATE => __('Create'),
                           UPDATE => __('Update'),
                           PURGE  => __('Purge')]
         ],
         // Boutons flottants : relais quand RP est inactif ; RP actif, ce droit
         // suffit aussi à afficher les boutons fournis par RP (leur contenu suit
         // les droits des fonctionnalités, cf. PluginRpUserpref::hasAnyRight).
         ['itemtype' => 'PluginGestionConfig',
            'label'    => __('Boutons flottants', 'gestion'),
            'field'    => 'plugin_gestion_boutons',
            'module'   => 'bl',
            'rights'   => [READ   => __("Bouton d'accueil (scanner / rechercher)", 'gestion'),
                           UPDATE => __('Bouton sur les tickets', 'gestion')]
         ],
      ];

      return $rights;
   }

   /**
    * Init profiles
    *
    **/
   static function translateARight($old_right) {
      switch ($old_right) {
         case '':
            return 0;
         case 'r' :
            return READ;
         case 'w':
            return ALLSTANDARDRIGHT;
         case '0':
         case '1':
            return $old_right;

         default :
            return 0;
      }
   }

   /**
    * Initialize profiles, and migrate it necessary
    */
   static function initProfile() {
      global $DB;
      $profile = new self();
      $dbu     = new DbUtils();

      //Add new rights in glpi_profilerights table
      foreach ($profile->getAllRights(true) as $data) {
         if ($dbu->countElementsInTable("glpi_profilerights",
                                        ["name" => $data['field']]) == 0) {
            ProfileRight::addProfileRights([$data['field']]);
         }
      }

      /*foreach ($DB->request("SELECT *
                           FROM `glpi_profilerights` 
                           WHERE `profiles_id`='" . $_SESSION['glpiactiveprofile']['id'] . "' 
                              AND `name` LIKE '%plugin_gestion%'") as $prof) {
         $_SESSION['glpiactiveprofile'][$prof['name']] = $prof['rights'];
      }*/

      $criteria = [
         'SELECT' => '*',
         'FROM'   => 'glpi_profilerights',
         'WHERE'  => [
            'profiles_id' => $_SESSION['glpiactiveprofile']['id'],
            'name'        => ['LIKE', '%plugin_gestion%']
         ]
      ];

      foreach ($DB->request($criteria) as $prof) {
         $_SESSION['glpiactiveprofile'][$prof['name']] = $prof['rights'];
      }
   }

   /**
    * Initialize profiles, and migrate it necessary
    */
   static function changeProfile() {
      global $DB;

      /*foreach ($DB->request("SELECT *
                           FROM `glpi_profilerights` 
                           WHERE `profiles_id`='" . $_SESSION['glpiactiveprofile']['id'] . "' 
                              AND `name` LIKE '%plugin_gestion%'") as $prof) {
         $_SESSION['glpiactiveprofile'][$prof['name']] = $prof['rights'];
      }*/

      $criteria = [
         'SELECT' => '*',
         'FROM'   => 'glpi_profilerights',
         'WHERE'  => [
            'profiles_id' => $_SESSION['glpiactiveprofile']['id'],
            'name'        => ['LIKE', '%plugin_gestion%']
         ]
      ];

      foreach ($DB->request($criteria) as $prof) {
         $_SESSION['glpiactiveprofile'][$prof['name']] = $prof['rights'];
      }

   }

   static function createFirstAccess($profiles_id) {
      self::addDefaultProfileInfos($profiles_id,
                                   ['plugin_gestion_add'          => ALLSTANDARDRIGHT,
                                    'plugin_gestion_sign'         => ALLSTANDARDRIGHT,
                                    'plugin_gestion'              => ALLSTANDARDRIGHT,
                                    'plugin_gestion_survey'       => ALLSTANDARDRIGHT,
                                    'plugin_gestion_boutons'      => READ | UPDATE], true);
   }

   static function removeRightsFromSession() {
      foreach (self::getAllRights(true) as $right) {
         if (isset($_SESSION['glpiactiveprofile'][$right['field']])) {
            unset($_SESSION['glpiactiveprofile'][$right['field']]);
         }
      }
   }

   static function removeRightsFromDB() {
      $plugprof = new ProfileRight();
      foreach (self::getAllRights(true) as $right) {
         $plugprof->deleteByCriteria(['name' => $right['field']]);
      }
   }

   /**
    * @param $profile
    **/
   static function addDefaultProfileInfos($profiles_id, $rights, $drop_existing = false) {

      $profileRight = new ProfileRight();
      $dbu          = new DbUtils();

      foreach ($rights as $right => $value) {
         if ($dbu->countElementsInTable('glpi_profilerights',
                                        ["profiles_id" => $profiles_id,
                                         "name"        => $right]) && $drop_existing) {
            $profileRight->deleteByCriteria(['profiles_id' => $profiles_id, 'name' => $right]);
         }
         if (!$dbu->countElementsInTable('glpi_profilerights',
                                         ["profiles_id" => $profiles_id,
                                          "name"        => $right])) {
            $myright['profiles_id'] = $profiles_id;
            $myright['name']        = $right;
            $myright['rights']      = $value;
            $profileRight->add($myright);

            // Session : seulement si c'est le profil actif. Ouvrir l'onglet Gestion
            // d'un autre profil ne doit pas changer mes propres droits.
            if ((int)($_SESSION['glpiactiveprofile']['id'] ?? 0) === (int)$profiles_id) {
               $_SESSION['glpiactiveprofile'][$right] = $value;
            }
         }
      }
   }
}
