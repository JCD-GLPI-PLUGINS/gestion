<?php
/**
 * Migration 1.8.8 -> 1.8.9 : les Documents des bons quittent la racine récursive.
 *
 * Les PDF des bons (signés, fusionnés avec le rapport RP ou non) étaient créés dans l'entité racine avec
 * `is_recursive` = 1 : tout profil ayant le droit Documents, même limité à une entité, les voyait tous. Ils
 * sont désormais créés dans l'entité du bon — celle de son ticket, à défaut celle du bon — sans récursivité.
 *
 * Les Documents déjà en base suivent la même règle, mais seulement ceux qui sont désignés par un bon
 * (`glpi_plugin_gestion_surveys.doc_id`) ET encore en racine récursive : aucun autre Document n'est touché.
 * Un Document désigné par des bons d'entités différentes reste où il est, et il est journalisé.
 *
 * Idempotente : un Document déplacé n'est plus en racine récursive, une nouvelle passe ne le revoit pas.
 */
function update_188_189(): void
{
   global $DB;

   $surveys = 'glpi_plugin_gestion_surveys';
   if (!$DB->tableExists($surveys)
       || !$DB->fieldExists($surveys, 'doc_id', false)
       || !$DB->fieldExists($surveys, 'tickets_id', false)
       || !$DB->fieldExists($surveys, 'entities_id', false)) {
      return;
   }

   $log = static function (string $message): void {
      Toolbox::logInFile('plugin-gestion', '1.8.9 : ' . $message . "\n");
   };

   // Entité attendue de chaque Document : celle du ticket du bon, à défaut (pas de ticket, ou ticket disparu)
   // celle du bon. Un Document partagé par plusieurs bons rassemble toutes leurs entités.
   $targets = [];
   try {
      $rows = $DB->request([
         'SELECT'     => [
            's.id AS survey_id',
            's.doc_id',
            's.tickets_id',
            's.entities_id AS survey_entity',
            't.id AS ticket_found',
            't.entities_id AS ticket_entity',
         ],
         'FROM'       => $surveys . ' AS s',
         'INNER JOIN' => [
            'glpi_documents AS d' => ['ON' => ['d' => 'id', 's' => 'doc_id']],
         ],
         'LEFT JOIN'  => [
            'glpi_tickets AS t' => ['ON' => ['t' => 'id', 's' => 'tickets_id']],
         ],
         'WHERE'      => [
            's.doc_id'       => ['>', 0],
            'd.entities_id'  => 0,
            'd.is_recursive' => 1,
         ],
      ]);
      foreach ($rows as $row) {
         $entity = (int)$row['survey_entity'];
         if ((int)$row['tickets_id'] > 0 && $row['ticket_found'] !== null) {
            $entity = (int)$row['ticket_entity'];
         }
         $targets[(int)$row['doc_id']][$entity][] = (int)$row['survey_id'];
      }
   } catch (Throwable $e) {
      $log('lecture des documents des bons impossible : ' . $e->getMessage());
      return;
   }

   $moved = 0;
   foreach ($targets as $doc_id => $entities) {
      if (count($entities) > 1) {
         $detail = [];
         foreach ($entities as $entity => $survey_ids) {
            $detail[] = 'entité ' . $entity . ' (bons ' . implode(', ', $survey_ids) . ')';
         }
         $log('document ' . $doc_id . ' laissé en racine récursive : il est désigné par des bons de plusieurs entités — '
            . implode(' ; ', $detail));
         continue;
      }
      $entity = (int)array_key_first($entities);
      try {
         // Le WHERE reprend l'état attendu : un Document modifié entre-temps n'est pas écrasé.
         $DB->update(
            'glpi_documents',
            ['entities_id' => $entity, 'is_recursive' => 0],
            ['id' => $doc_id, 'entities_id' => 0, 'is_recursive' => 1]
         );
         if ($DB->affectedRows() > 0) {
            $moved++;
         }
      } catch (Throwable $e) {
         $log('document ' . $doc_id . ' non déplacé dans l\'entité ' . $entity . ' : ' . $e->getMessage());
      }
   }

   if ($moved > 0) {
      $log($moved . ' document(s) de bon passé(s) de la racine récursive à l\'entité de leur bon (ticket, à défaut bon), sans récursivité.');
   }
}
