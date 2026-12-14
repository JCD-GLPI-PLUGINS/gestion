<?php
/*
 * Module FPDI PDF-Parser (Setasign), facultatif et payant.
 *
 * Il n'est pas fourni avec le plugin : sa licence ne permet pas de le publier.
 * Déposé dans vendor/setasign/fpdi_pdf-parser/, il est chargé tout seul par FPDI.
 * Sans lui, FPDI lit les PDF simples, mais ni les PDF compressés (1.5 et plus),
 * ni les PDF protégés. Cette classe explique alors à l'utilisateur quoi demander.
 */

if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access directly to this file");
}

use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use setasign\Fpdi\PdfParser\PdfParserException;

class PluginGestionPdfmodule {

   static function isInstalled(): bool {
      return class_exists('setasign\FpdiPdfParser\PdfParser\PdfParser');
   }

   /** L'erreur vient-elle d'un PDF que seul le module sait lire ? */
   static function isNeededFor(Throwable $e): bool {
      if (self::isInstalled()) {
         return false;
      }
      if ($e instanceof CrossReferenceException) {
         return in_array(
            $e->getCode(),
            [CrossReferenceException::COMPRESSED_XREF, CrossReferenceException::ENCRYPTED],
            true
         );
      }
      return $e instanceof PdfParserException
         && $e->getCode() === PdfParserException::IMPLEMENTED_IN_FPDI_PDF_PARSER;
   }

   /** Message à montrer : l'explication si le module manque, sinon l'erreur d'origine. */
   static function explain(Throwable $e): string {
      if (!self::isNeededFor($e)) {
         return $e->getMessage();
      }
      return __('ce PDF est compressé ou protégé, et le module FPDI PDF-Parser n\'est pas installé. Voir la documentation du plugin, page Installation.', 'gestion');
   }
}
