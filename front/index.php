<?php
/**
 * Accueil du plugin : compteurs de ce qui attend, puis une carte par module (cf. PluginGestionHub).
 * C'est la page de l'entrée du menu « Gestion ».
 */
include('../../../inc/includes.php');
Session::checkLoginUser();
if (!PluginGestionHub::canView()) {
   throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}

PluginGestionHub::refreshMenu();
Html::header(PluginGestionHub::title(), $_SERVER['PHP_SELF'], 'management', 'plugingestionmenu');
PluginGestionHub::showHub();
Html::footer();
