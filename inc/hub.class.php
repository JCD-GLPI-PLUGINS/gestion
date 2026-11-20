<?php
/**
 * Accueil du plugin en modules (même présentation que l'accueil de Print Gestion) : en haut les compteurs de ce qui
 * attend, puis une carte par module avec ses pages. Chaque page d'un module porte une barre « Accueil » suivie des
 * pages de ce module.
 *
 * Deux modules, chacun allumé ou coupé dans les réglages (carte « Activation des modules », comme Print Gestion) :
 * « Bons de livraison » (tout ce qui touche aux bons et documents à signer) et « Signature à distance », qui en
 * dépend. Un module coupé disparaît partout : carte, menu, pages (refusées même par leur adresse), onglets et
 * boutons du ticket, application, tâches ; ses lignes de droits sont grisées dans les profils. Un module allumé
 * s'affiche si le profil a le droit d'au moins une de ses pages. L'entrée du menu GLPI (fil d'Ariane, boutons du
 * haut) est construite ici, à partir des mêmes modules.
 */

if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access this file directly");
}

class PluginGestionHub {

   /** Clés des pages dans le menu du plugin (5e paramètre de Html::header()). */
   const OPT_LIST   = 'gestion_list';
   const OPT_REMOTE = 'gestion_remote';

   /** Adresse de l'accueil dans le dossier du plugin. */
   const HUB_PATH = '/front/index.php';

   /** Révision de l'entrée du menu : à monter quand ses options changent, les menus gardés en session sont refaits. */
   const MENU_REV = '3';

   /** Interrupteur du module « Bons de livraison » (glpi_configs, contexte « plugin:gestion ») ; allumé par défaut. */
   const CFG_BL = 'module_bl';

   /** Les deux modules, dans l'ordre de l'accueil et des réglages. */
   const MODULES = ['bl', 'remote'];

   /** Libellé d'un module (réglages, onglet du profil). */
   static function moduleLabel(string $key): string {
      switch ($key) {
         case 'bl':
            return __('Bons de livraison', 'gestion');
         case 'remote':
            return __('Signature à distance', 'gestion');
      }
      return $key;
   }

   /**
    * Le module est-il allumé dans les réglages ? « Signature à distance » demande aussi « Bons de livraison » (on y
    * fait signer des bons). Un module inconnu est coupé. Lu par les plugins RP et Print Gestion : bons coupés, ils
    * font comme si Gestion était absent.
    */
   static function moduleOn(string $key): bool {
      switch ($key) {
         case 'bl':
            static $bl = null;
            if ($bl === null) {
               try {
                  $bl = (string)(Config::getConfigurationValues('plugin:gestion', [self::CFG_BL])[self::CFG_BL] ?? '1') !== '0';
               } catch (\Throwable $e) {
                  $bl = true;
               }
            }
            return $bl;
         case 'remote':
            return self::moduleOn('bl') && class_exists('PluginGestionProof') && PluginGestionProof::ready()
               && PluginGestionProof::remoteSwitch();
      }
      return false;
   }

   /** Désinstallation du plugin (appelée par plugin_gestion_uninstall) : l'interrupteur des bons part avec lui. */
   static function uninstall($migration = null): void {
      try {
         Config::deleteConfigurationValues('plugin:gestion', [self::CFG_BL]);
      } catch (\Throwable $e) {
         // Rien à retirer.
      }
   }

   /** Page d'un module coupé : refusée, quels que soient les droits du profil. */
   static function checkModule(string $key): void {
      if (!self::moduleOn($key)) {
         throw new \Glpi\Exception\Http\AccessDeniedHttpException(
            sprintf(__('Le module « %s » est coupé dans les réglages du plugin.', 'gestion'), self::moduleLabel($key))
         );
      }
   }

   // ------------------------------------------------------------------
   // Modules
   // ------------------------------------------------------------------

   /**
    * Les modules, dans l'ordre de l'accueil. Une page : clé (option du menu), libellé, icône, adresse dans le dossier
    * du plugin, droit déjà calculé ; « crumb » : libellé court du fil d'Ariane (GLPI le coupe à 17 caractères) ;
    * « tab » => false pour un geste qui n'est pas une page (il figure sur la carte, ni dans la barre ni dans le menu).
    */
   static function modules(): array {
      // Signature à distance : interrupteur commun aux plugins RP et Gestion, droit « Signature à distance » du profil.
      $remote = self::moduleOn('remote') && PluginGestionProof::canFollow();
      $modules = [];
      $read   = self::moduleOn('bl') && Session::haveRight('plugin_gestion_survey', READ);
      $create = $read && Session::haveRight('plugin_gestion_survey', CREATE);
      $modules['bl'] = [
         'label' => __('Bons de livraison', 'gestion'),
         'icon'  => 'ti ti-truck-delivery',
         'tabs'  => [
            [
               'key'     => self::OPT_LIST,
               'label'   => __('Tous les BL', 'gestion'),
               'icon'    => 'ti ti-list',
               'path'    => '/front/survey.php',
               'allowed' => $read,
            ],
            [
               'key'     => 'gestion_add',
               'label'   => __('Ajouter un BL', 'gestion'),
               'icon'    => 'ti ti-plus',
               'path'    => '/front/survey.form.php',
               'allowed' => $create,
               'tab'     => false,
            ],
            [
               'key'     => 'gestion_signbl',
               'label'   => __('Signature BL', 'gestion'),
               'icon'    => 'ti ti-signature',
               'path'    => '/front/survey.php?signature_bl=1',
               'allowed' => $create,
               'tab'     => false,
            ],
         ],
      ];
      $modules['remote'] = [
         'label' => __('Signature à distance', 'gestion'),
         'icon'  => 'ti ti-send',
         'tabs'  => [[
            'key'     => self::OPT_REMOTE,
            'label'   => __('Demandes envoyées', 'gestion'),
            'icon'    => 'ti ti-mail-forward',
            'path'    => '/front/signrequest.php',
            'allowed' => $remote,
         ]],
      ];
      return $modules;
   }

   /** Modules que ce profil voit, réduits aux pages qu'il peut ouvrir (calculés une fois par page). */
   static function visibleModules(): array {
      static $visible = null;
      if ($visible === null) {
         $visible = [];
         foreach (self::modules() as $key => $module) {
            $module['tabs'] = array_values(array_filter($module['tabs'], static fn(array $t): bool => !empty($t['allowed'])));
            if ($module['tabs'] !== []) {
               $visible[$key] = $module;
            }
         }
      }
      return $visible;
   }

   /** L'accueil s'ouvre-t-il pour ce profil ? (au moins une page d'un module) */
   static function canView(): bool {
      return self::visibleModules() !== [];
   }

   /** Le module visible qui contient cette page, ou null. */
   private static function moduleOf(string $key): ?array {
      foreach (self::visibleModules() as $module) {
         foreach ($module['tabs'] as $t) {
            if ($t['key'] === $key) {
               return $module;
            }
         }
      }
      return null;
   }

   // ------------------------------------------------------------------
   // Menu GLPI
   // ------------------------------------------------------------------

   /** Nom de l'entrée du plugin dans le menu « Gestion ». */
   static function title(): string {
      return PluginGestionMenu::getMenuName();
   }

   /** Boutons du haut, communs à toutes les pages du plugin. */
   private static function menuLinks(): array {
      $links = [];
      // « + Ajouter » et « Signature BL » restent en haut (ils sont aussi sur la carte du module), pour qui peut créer.
      foreach (self::visibleModules()['bl']['tabs'] ?? [] as $t) {
         if ($t['key'] === 'gestion_add') {
            $links['add'] = PLUGIN_GESTION_NOTFULL_WEBDIR . $t['path'];
         } elseif ($t['key'] === 'gestion_signbl') {
            $links['Signature BL'] = PLUGIN_GESTION_NOTFULL_WEBDIR . $t['path'];
         }
      }
      return $links;
   }

   /**
    * Entrée du menu : l'accueil, et une option par page (fil d'Ariane « … / <entrée> / <page> »). Vide sans aucune
    * page permise : l'entrée disparaît du menu.
    */
   static function menuContent(): array {
      $modules = self::visibleModules();
      if ($modules === []) {
         return [];
      }
      $base = PLUGIN_GESTION_NOTFULL_WEBDIR;
      $menu = [
         'title' => self::title(),
         'page'  => $base . self::HUB_PATH,
         'icon'  => PluginGestionMenu::getIcon(),
         'links' => self::menuLinks(),
         // Lu par refreshMenu() seulement ; GLPI ignore cette clé.
         'plugin_gestion_hub' => self::MENU_REV,
      ];
      foreach ($modules as $module) {
         foreach ($module['tabs'] as $t) {
            $option = $t['option'] ?? $t['key'];
            if (($t['tab'] ?? true) === false || isset($menu['options'][$option])) {
               continue;
            }
            $menu['options'][$option] = [
               'title' => $t['crumb'] ?? $t['label'],
               'page'  => $base . ($t['option_path'] ?? $t['path']),
               'icon'  => $t['option_icon'] ?? $t['icon'],
            ];
         }
      }
      return $menu;
   }

   /**
    * Option du menu à passer à Html::header() pour une page : le fil d'Ariane va jusqu'à la page. Gestion : aucune,
    * le fil s'arrête à « Bons de livraison » — avec un cran de plus, « + Ajouter » et « Signature BL » ne tiennent plus
    * sur la ligne du haut ; la barre du module dit sur quelle page on est.
    */
   static function headerOption(string $option): string {
      return '';
   }

   /**
    * GLPI garde le menu en session : celui d'avant l'accueil à modules, ou d'une révision plus ancienne, est refait
    * une fois. À appeler avant Html::header().
    */
   static function refreshMenu(): void {
      $entry = $_SESSION['glpimenu']['management']['content'][strtolower('plugingestionmenu')] ?? null;
      if (is_array($entry) && ($entry['plugin_gestion_hub'] ?? null) !== self::MENU_REV) {
         unset($_SESSION['glpimenu']);
      }
   }

   // ------------------------------------------------------------------
   // Écrans
   // ------------------------------------------------------------------

   /**
    * Barre du module, en haut de chacune de ses pages : « Accueil », puis les pages du module que ce profil peut
    * ouvrir (même présentation que les modules de Print Gestion).
    */
   static function showTabBar(string $active): void {
      $base   = PLUGIN_GESTION_WEBDIR;
      $module = self::moduleOf($active);
      echo "<style>
.nav.plugin-gestion-tabs .nav-link { color: var(--tblr-secondary, #6c757d); padding-left: .75rem; padding-right: .75rem; }
.nav.plugin-gestion-tabs .nav-item + .nav-item { margin-left: 0; }
.nav.plugin-gestion-tabs .nav-link:hover, .nav.plugin-gestion-tabs .nav-link:focus { color: var(--tblr-body-color); }
.nav.plugin-gestion-tabs .nav-link.active { color: var(--tblr-body-color); font-weight: 600; }
</style>";
      echo "<div class='card mb-2'><div class='card-body py-2 px-3'>"
         . "<ul class='nav nav-tabs nav-bordered plugin-gestion-tabs border-0 flex-wrap mb-0'>";
      echo "<li class='nav-item'><a class='nav-link' href='" . htmlescape($base . self::HUB_PATH) . "'>"
         . "<i class='ti ti-home me-1'></i>" . htmlescape(__('Accueil', 'gestion')) . '</a></li>';
      foreach ($module['tabs'] ?? [] as $t) {
         if (($t['tab'] ?? true) === false) {
            continue;
         }
         echo "<li class='nav-item'><a class='nav-link" . ($t['key'] === $active ? ' active' : '') . "' href='"
            . htmlescape($base . $t['path']) . "'><i class='" . htmlescape($t['icon']) . " me-1'></i>"
            . htmlescape($t['label']) . '</a></li>';
      }
      echo '</ul></div></div>';
   }

   /** Compteurs de l'accueil : ce qui attend, chacun ouvre sa liste. Un compteur en échec vaut 0, l'accueil reste. */
   private static function statCards(): array {
      $modules = self::visibleModules();
      $cards   = [];
      if (isset($modules['bl'])) {
         $bl = self::blStatCards();
         $cards[] = $bl['all'];
         $cards[] = $bl['unsigned'];
         $cards[] = $bl['late'];
      }
      if (isset($modules['remote']) && ($card = PluginGestionProof::statCard()) !== null) {
         $cards[] = $card;
      }
      return $cards;
   }

   /** Compteurs des bons (accueil et liste des bons) : tous, signés, non signés, non signés depuis plus de 14 jours. */
   static function blStatCards(): array {
      $table = 'glpi_plugin_gestion_surveys';
      $n     = ['signed' => 0, 'unsigned' => 0, 'late' => 0];
      try {
         $entity_crit   = getEntitiesRestrictCriteria($table);
         $late_limit    = date('Y-m-d H:i:s', time() - (14 * DAY_TIMESTAMP));
         $n['signed']   = countElementsInTable($table, ['signed' => 1] + $entity_crit);
         $n['unsigned'] = countElementsInTable($table, ['signed' => 0] + $entity_crit);
         $n['late']     = countElementsInTable($table, ['signed' => 0, 'date_creation' => ['<', $late_limit]] + $entity_crit);
      } catch (\Throwable $e) {
         Toolbox::logInFile('plugin-gestion', 'Compteurs des bons : ' . $e->getMessage() . "\n");
      }
      // Options de recherche : 5 = signé (oui / non), 6 = date de création (valeur Y-m-d).
      $list         = PLUGIN_GESTION_WEBDIR . '/front/survey.php';
      $url_unsigned = $list . '?reset=reset&criteria[0][link]=AND&criteria[0][field]=5&criteria[0][searchtype]=equals&criteria[0][value]=0';
      return [
         'all'      => ['url' => $list . '?reset=reset', 'label' => 'Tous les BL', 'count' => $n['signed'] + $n['unsigned'], 'color' => 'primary', 'icon' => 'ti ti-list'],
         'signed'   => ['url' => $list . '?reset=reset&criteria[0][link]=AND&criteria[0][field]=5&criteria[0][searchtype]=equals&criteria[0][value]=1',
            'label' => 'BL signés', 'count' => $n['signed'], 'color' => 'success', 'icon' => 'ti ti-circle-check'],
         'unsigned' => ['url' => $url_unsigned, 'label' => 'BL non signés', 'count' => $n['unsigned'], 'color' => 'warning', 'icon' => 'ti ti-signature'],
         'late'     => ['url' => $url_unsigned . '&criteria[1][link]=AND&criteria[1][field]=6&criteria[1][searchtype]=lessthan&criteria[1][value]='
               . urlencode(date('Y-m-d', time() - (14 * DAY_TIMESTAMP))),
            'label' => 'Non signés depuis + de 14 jours', 'count' => $n['late'], 'color' => 'danger', 'icon' => 'ti ti-alert-triangle',
            'tooltip' => 'Bons de livraison non signés depuis plus de 14 jours'],
      ];
   }

   /** L'accueil : compteurs, puis une carte par module (ses pages, et ses gestes). */
   static function showHub(): void {
      $cards = self::statCards();
      if ($cards !== []) {
         echo "<div class='card mb-3' id='plugingestionHubStats'><div class='card-body py-2 px-3 d-flex flex-wrap align-items-center'>";
         foreach ($cards as $i => $c) {
            $title = trim((string)($c['tooltip'] ?? '')) !== '' ? $c['tooltip'] : $c['label'];
            echo ($i > 0 ? "<div class='vr mx-3 my-1'></div>" : '')
               . "<a href='" . htmlescape($c['url']) . "' class='d-flex align-items-center gap-2 text-decoration-none text-reset py-1' title='" . htmlescape($title) . "'>"
               . "<span class='avatar avatar-sm bg-" . htmlescape($c['color']) . "-lt'><i class='" . htmlescape($c['icon']) . "'></i></span>"
               . "<span class='d-flex flex-column lh-sm'><span class='h2 fw-bold mb-0'>" . (int)$c['count'] . '</span>'
               . "<span class='text-muted small'>" . htmlescape($c['label']) . '</span></span></a>';
         }
         echo '</div></div>';
      }

      $base = PLUGIN_GESTION_WEBDIR;
      echo "<h4 class='mb-2'>" . htmlescape(__('Modules', 'gestion')) . '</h4>';
      echo "<div class='row g-3'>";
      foreach (self::visibleModules() as $key => $module) {
         echo "<div class='col-md-6 col-xl-4' data-module='" . htmlescape($key) . "'><div class='card h-100'>"
            . "<div class='card-header d-flex align-items-center'><i class='" . htmlescape($module['icon']) . " me-2 fs-2 text-secondary'></i>"
            . "<h3 class='card-title mb-0'>" . htmlescape($module['label']) . '</h3></div>'
            . "<div class='list-group list-group-flush'>";
         foreach ($module['tabs'] as $t) {
            echo "<a href='" . htmlescape($base . $t['path']) . "' class='list-group-item list-group-item-action d-flex align-items-center'>"
               . "<i class='" . htmlescape($t['icon']) . " me-2 text-muted'></i>" . htmlescape($t['label'])
               . "<i class='ti ti-chevron-right ms-auto text-muted'></i></a>";
         }
         echo '</div></div></div>';
      }
      echo '</div>';
   }

   // ------------------------------------------------------------------
   // Configuration : carte « Activation des modules »
   // ------------------------------------------------------------------

   /** Ce qui disparaît quand le module est coupé (bulle d'aide des réglages). */
   private static function moduleHelp(string $key): string {
      switch ($key) {
         case 'bl':
            return __("Tout ce qui touche aux bons et documents à signer : signature dans le ticket (écran, tablette, application), listes « Tous les BL », ajout de documents, boutons flottants, signature à l'ajout de tâche, facturation comptoir. Coupé : tout disparaît (et la signature à distance avec) ; RP et Print Gestion font comme si Gestion était absent. Les bons déjà signés restent dans les tickets.", 'gestion');
         case 'remote':
            return __("Signature par le client, à distance, par mail, depuis la fenêtre des bons (bon seul, ou rapport + bons). Coupé : le bouton, la liste des demandes, sa carte, l'envoi groupé et les relances disparaissent ; les demandes en attente sont annulées (le lien du client ne fonctionne plus). Demande le module « Bons de livraison ».", 'gestion');
      }
      return '';
   }

   /** Carte « Activation des modules » de la configuration du plugin : un interrupteur par module. */
   static function showConfig(): void {
      $pending = (self::moduleOn('remote') && class_exists('PluginGestionProof')) ? PluginGestionProof::pendingTotal() : 0;
      echo "<div class='card mb-3'><div class='card-header'><h3 class='card-title mb-0'>"
         . htmlescape(__('Activation des modules', 'gestion')) . '</h3></div>'
         . "<div class='card-body'><p class='text-muted mb-3'>"
         . htmlescape(__("Allumez seulement ce que vous utilisez. Un module coupé disparaît partout (menu, accueil, pages, onglets et boutons du ticket, application, tâches) et ses lignes de droits sont grisées dans les profils ; ses données restent.", 'gestion'))
         . "</p><div class='row g-3'>";
      foreach (self::MODULES as $key) {
         $id       = 'gestion_module_' . $key;
         $on       = self::moduleOn($key);
         $disabled = $key === 'remote' && !self::moduleOn('bl');
         $extra    = $key === 'remote' ? " data-pending='" . (int)$pending . "' data-was-on='" . ($on ? 1 : 0) . "'" : '';
         echo "<div class='col-md-6'><div class='form-check form-switch'>"
            . "<input type='hidden' name='" . $id . "' value='0'>"
            . "<input type='checkbox' class='form-check-input' id='" . $id . "' name='" . $id . "' value='1'"
            . ($on ? ' checked' : '') . ($disabled ? ' disabled' : '') . $extra . '>'
            . "<label class='form-check-label" . ($disabled ? ' text-muted' : '') . "' for='" . $id . "'>" . htmlescape(self::moduleLabel($key))
            . " <i class='fa-solid fa-circle-info text-secondary ms-1' data-bs-toggle='tooltip' data-bs-placement='top' title=\"" . htmlescape(self::moduleHelp($key)) . "\"></i>"
            . ($disabled ? " <span class='small'>(" . htmlescape(__('demande « Bons de livraison »', 'gestion')) . ')</span>' : '')
            . '</label></div></div>';
      }
      echo '</div></div></div>';
      // Couper la signature à distance (ou les bons, qui l'emportent) annule les demandes en attente : confirmation.
      $question = __("%d demande(s) de signature à distance attendent la réponse du client. Couper le module les annule : le lien envoyé au client ne fonctionnera plus. Continuer ?", 'gestion');
      echo "<script>
(function () {
   var remote = document.getElementById('gestion_module_remote');
   var bl     = document.getElementById('gestion_module_bl');
   if (!remote || !remote.form) { return; }
   if (bl) {
      bl.addEventListener('change', function () {
         remote.disabled = !bl.checked;
         if (!bl.checked) { remote.checked = false; }
      });
   }
   remote.form.addEventListener('submit', function (e) {
      var pending = parseInt(remote.getAttribute('data-pending') || '0', 10);
      if (remote.getAttribute('data-was-on') === '1' && !remote.checked && pending > 0
          && !window.confirm(" . json_encode($question) . ".replace('%d', pending))) {
         e.preventDefault();
         remote.checked = true;
         remote.disabled = false;
         if (bl) { bl.checked = true; }
      }
   });
})();
</script>";
   }

   /** Enregistre les interrupteurs postés par la page de configuration ; le menu de la session est refait. */
   static function saveConfig(array $post): void {
      try {
         $bl_on = null;
         if (isset($post['gestion_module_bl'])) {
            $bl_on = (int)$post['gestion_module_bl'] === 1;
            Config::setConfigurationValues('plugin:gestion', [self::CFG_BL => $bl_on ? 1 : 0]);
         }
         if ((isset($post['gestion_module_remote']) || $bl_on === false) && class_exists('PluginGestionProof') && PluginGestionProof::ready()) {
            // Bons coupés : la signature à distance, qui en dépend, est coupée avec eux.
            $remote_on = $bl_on !== false && (int)($post['gestion_module_remote'] ?? 0) === 1;
            $cancelled = PluginGestionProof::setRemoteSwitch($remote_on);
            if ($cancelled > 0) {
               Session::addMessageAfterRedirect(htmlescape(sprintf(
                  __('Signature à distance coupée : %d demande(s) en attente annulée(s).', 'gestion'), $cancelled
               )), false, INFO);
            }
         }
         unset($_SESSION['glpimenu']);
      } catch (\Throwable $e) {
         if (class_exists('PluginGestionLogger')) {
            PluginGestionLogger::error('config', 'Configuration (modules) : ' . $e->getMessage());
         }
      }
   }
}
