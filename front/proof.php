<?php
PluginGestionHub::checkModule('bl'); // module coupé dans les réglages : page refusée
/**
 * Ancienne liste séparée des preuves. Les preuves se consultent désormais depuis la liste des documents
 * (colonne « Preuve ») et sur la fiche de chaque document (onglet « Preuve ») : cette adresse y renvoie.
 */
include('../../../inc/includes.php');
Session::checkLoginUser();
Html::redirect(PLUGIN_GESTION_WEBDIR . '/front/survey.php');
