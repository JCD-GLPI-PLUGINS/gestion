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

/**
 * Class PluginGestionMenu
 */
class PluginGestionMenu extends CommonGLPI
{
   static string $rightname = 'plugin_gestion_survey';

   /**
    * @return translated
    */
   static function getMenuName() {
      return __('Bons de livraison', 'gestion');
   }

   /**
    * Entrée de menu Gestion > Bons de livraison : l'accueil du plugin en modules (PluginGestionHub), une option
    * par page pour le fil d'Ariane ; « + Ajouter » et « Signature BL » en haut pour qui peut créer.
    */
   static function getMenuContent() {
      return PluginGestionHub::menuContent();
   }

   static function getIcon() {
      return "fa-solid fa-file-signature";
   }

   static function removeRightsFromSession() {
      if (isset($_SESSION['glpimenu']['management']['types']['PluginGestionMenu'])) {
         unset($_SESSION['glpimenu']['management']['types']['PluginGestionMenu']);
      }
      if (isset($_SESSION['glpimenu']['management']['content']['plugingestionmenu'])) {
         unset($_SESSION['glpimenu']['management']['content']['plugingestionmenu']);
      }
   }
}
