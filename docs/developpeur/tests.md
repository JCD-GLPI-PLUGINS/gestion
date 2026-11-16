---
title: Tests et CI
parent: Documentation développeur
nav_order: 3
---

# Tests et CI

Le workflow `.github/workflows/ci.yml` tourne à chaque poussée sur la branche (`GLPI_11` ou `GLPI_12`), sur les
demandes de fusion, et à la demande (*workflow_dispatch*).

| Tâche | Ce qu'elle vérifie |
|---|---|
| **Syntaxe** | `php -l` sur chaque fichier, PHP 8.2 à 8.5 (GLPI 11) ou 8.3 à 8.5 (GLPI 12). |
| **GLPI — installation** | Vrai GLPI (11.0.12 ou 12.0.1) sur MariaDB, plugin installé et activé. |
| **GLPI — mise à jour** | Même chose en partant de la dernière release de la branche, puis `plugin:install --force`. |
| **Chargement des classes** | `.github/ci/load_classes.php` : chaque classe chargée contre le code de GLPI. |
| **Parcours des pages** | `.github/ci/smoke.py` : pages et onglets de GLPI (ticket, configuration, profil…) et pages du plugin ; échoue sur une erreur 500 ou une ligne nouvelle dans `php-errors.log`. |
| **Règles du plugin** | `.github/ci/test_regles.php` (ci-dessous). |
| **Failles des dépendances** | `composer audit` sur `composer.lock` ; non bloquant. |

## Le test des règles

`php .github/ci/test_regles.php <dossier GLPI>` démarre le noyau de GLPI et vérifie :

| Règle | Contrôle |
|---|---|
| Fiche d'un bon | `getNameField()` vaut `bl` ; `getName()` rend le nom du fichier. |
| Colonnes par défaut | Posées une fois (6 colonnes, utilisateur 0), pas de doublon, colonnes personnelles intactes. |
| Fenêtre de signature | Le titre connaît le mode « BL seul » et est recalculé au changement de mode. |
| Code mort | `ajax/task_signature_form.php` absent, plus d'appel, une seule `openSignatureModal()`. |
| Heure de signature | Les trois traitements posent le fuseau local avant leur première date ; le fuseau du serveur (UTC) n'est pas gardé quand GLPI ne gère pas les fuseaux. |

La génération des PDF n'a pas de test automatique : elle se vérifie en signant de vrais bons sur le GLPI 12 de test
(bons fictifs MAIRIEEXEMPLE et CABINETDEMO) avant toute mise en production.

## Avant de pousser

- `php -l` sur les fichiers touchés et `node --check public/js/*.js` ;
- fins de ligne : plusieurs fichiers mélangent CRLF et LF ; modifier ligne par ligne en gardant la fin de ligne de
  chacune, et contrôler avec `git ls-files --eol` ;
- monter `PLUGIN_GESTION_ASSETS_REV` si un fichier de `public/js` ou `public/css` change ;
- essai sur le GLPI 12 de test, puis report sur GLPI 11.

## Versions et releases

- Numéro dans `setup.php` (`PLUGIN_GESTION_VERSION`). Les migrations sont dans `install/update_*.php`, appelées par
  `hook.php`.
- Chaque version a sa section dans `CHANGELOG.md` ; la release en reprend le contenu.
- Tags : `gestion-GLPI_11-<version>` (GLPI 11) et `gestion-GLPI_12-<version>` (GLPI 12).
- **Pas de changement de base** : la correction peut être republiée sous le même numéro (tag déplacé, notes
  complétées). **Changement de base** : nouvelle version, migration, nouvelle release.
- Le lien du plugin (`homepage`) mène au site de documentation.
