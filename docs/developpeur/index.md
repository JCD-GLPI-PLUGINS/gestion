---
title: Documentation développeur
nav_order: 4
has_children: true
permalink: /developpeur/
---

# Documentation développeur

Pour qui reprend le code du plugin. Clé technique : `gestion` (dossier, tables, droits) ; nom affiché :
« Gestion signature PDF », menu « Bons de livraison ».

| Page | Contenu |
|---|---|
| [Architecture](architecture.md) | Fichiers, classes, crochets GLPI, flux de signature (schémas), accueil et modules, signature à distance et envoi groupé, interaction avec RP |
| [Données](donnees.md) | Tables, dossiers de fichiers, configuration, droits |
| [Tests et CI](tests.md) | Ce que vérifie la CI, le test des règles, publier une version |

Le `README.md` du dépôt garde les notes de conception détaillées (arbitrages du formulaire groupé, rangement des PDF,
suppression définitive) ; le `CHANGELOG.md`, l'historique de chaque version.

## En bref

- Un **bon** est une ligne de `glpi_plugin_gestion_surveys`, rattachée à un ticket, avec sa source (`Local` ou
  `Sage`) et son état (`signed`).
- La **signature** passe toujours par le même formulaire (`ajax/cri.php`, rendu par `PluginGestionCri`), ouvert par
  `gestion_loadCriForm()` depuis toutes les portes (onglet ticket, bandeaux, planning, page mobile de RP, boutons
  flottants). Le formulaire poste vers l'une des pages de traitement : `traitement.php` (un bon),
  `traitement_combined.php` (un bon + rapport RP), `traitement_combined_multi.php` (plusieurs bons, avec ou sans
  rapport).
- Le PDF est écrit avec **FPDI/FPDF** (`vendor/`) : signature, nom, date et technicien sur la dernière page, aux
  positions de la configuration.
- Les **applications** (technicien, tablettes) passent par `public/api/*.php`, déclarés sans contrôle de session au
  pare-feu de GLPI : chacun authentifie lui-même.
- L'**accueil** (`front/index.php`, `PluginGestionHub`) ouvre l'entrée du menu : compteurs, puis une carte par module
  (*Bons de livraison*, *Signature à distance*), selon les droits ; **+ Ajouter** et **Signature BL** restent en haut.
- La **signature à distance** (`PluginGestionProof`) partage son moteur et ses réglages avec RP ; l'action de masse
  de la liste des bons envoie un seul mail par client (envoi groupé).

## Deux branches, deux versions de GLPI

| Branche | GLPI | Version | Particularités |
|---|---|---|---|
| `GLPI_11` | 11.0.x | 1.8.x | Branche par défaut ; ce site est publié depuis son dossier `docs/`. Jetons CSRF (y compris pour le rejeu hors ligne, en-tête `X-Glpi-Csrf-Token`, `ajax/csrf.php`) ; diagnostic CSRF temporaire dans `setup.php`. |
| `GLPI_12` | 12.0.x | 1.8.x | Propriétés typées (`static string $rightname`) ; pas de jeton CSRF (contrôle `Sec-Fetch-Site` / `Origin`) ; pas d'`include` de `inc/includes.php` ; `htmlescape()`, exceptions HTTP ; API de GLPI v3 (`/api.php/v3.0/token`) ; sessions temporaires pour les endpoints qui ne rejouent pas de page de GLPI (lecture, et tablettes `device_*` depuis la 1.8.9), session enregistrée pour `bl_sign`, `combined_sign` et `bl_transport_dispatch` ; taille des documents renseignée. |

Toute correction se fait sur les **deux** branches. La révision des fichiers JS/CSS (`PLUGIN_GESTION_ASSETS_REV` dans
`setup.php`) est montée à chaque modification d'un fichier de `public/js` ou `public/css` : elle force les navigateurs
à recharger le fichier sans changer la version du plugin.
