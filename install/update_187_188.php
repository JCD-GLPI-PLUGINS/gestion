<?php
/**
 * Migration 1.8.7 -> 1.8.8 : documents liés.
 *
 * `name` des bons : colonne calculée (le nom du document, `bl`), jamais écrite. La liste « Éléments rattachés » d'un document
 * GLPI cherche et trie ses éléments par `name` ; sans elle, choisir un bon y donnait une erreur SQL.
 *
 * Idempotente.
 */
function update_187_188(): void
{
   global $DB;

   $table = 'glpi_plugin_gestion_surveys';
   if (!$DB->tableExists($table) || !$DB->fieldExists($table, 'bl', false) || $DB->fieldExists($table, 'name', false)) {
      return;
   }
   try {
      $DB->doQuery("ALTER TABLE `$table` ADD COLUMN `name` varchar(255) GENERATED ALWAYS AS (`bl`) VIRTUAL");
   } catch (Throwable $e) {
      Toolbox::logInFile('plugin-gestion', '1.8.8 : colonne name des bons non posée : ' . $e->getMessage() . "\n");
   }
}
