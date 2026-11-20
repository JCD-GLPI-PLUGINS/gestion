<?php
PluginGestionHub::checkModule('remote'); // module coupé dans les réglages : page refusée
/**
 * Suivi des demandes de signature à distance : compteurs, puis liste native de GLPI (moteur de recherche).
 * Page du module « Signature à distance » de l'accueil du plugin.
 */
include('../../../inc/includes.php');
Session::checkLoginUser();
if (!PluginGestionProof::ready() || !PluginGestionProof::canFollow()) {
   throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}

PluginGestionSignrequest::ensureDefaultDisplay();

PluginGestionHub::refreshMenu();
Html::header(PluginGestionSignrequest::getTypeName(2), $_SERVER['PHP_SELF'], 'management', 'plugingestionmenu', PluginGestionHub::headerOption(PluginGestionHub::OPT_REMOTE));
PluginGestionHub::showTabBar(PluginGestionHub::OPT_REMOTE);
PluginGestionProof::showRequestStats();
Search::show('PluginGestionSignrequest');
Html::footer();
