<?php
/**
 * Migration 1.8.10 -> 1.8.11 : modèles de mails.
 *
 * `gabarit_invoice` : modèle GLPI du mail « Facture scannée depuis la tablette », jusque-là écrit dans le code. Les modèles
 * du plugin sont créés s'ils manquent ; ceux qui n'ont jamais été modifiés prennent le texte actuel.
 *
 * Idempotente.
 */
function update_1810_1811(): void
{
   global $DB;

   $table = 'glpi_plugin_gestion_configs';
   if (!$DB->tableExists($table)) {
      return;
   }
   $new = !$DB->fieldExists($table, 'gabarit_invoice', false);
   if ($new) {
      $DB->doQuery("ALTER TABLE `$table` ADD `gabarit_invoice` INT(10) NOT NULL DEFAULT '0'");
   }
   PluginGestionMail::installMailTemplates($new);
}
