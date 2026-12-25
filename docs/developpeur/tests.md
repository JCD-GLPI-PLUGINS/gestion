---
title: Tests et CI
parent: Documentation développeur
nav_order: 3
---

# Tests et CI

Le workflow `.github/workflows/ci.yml` est prévu pour tourner à chaque poussée sur la branche (`GLPI_11` ou
`GLPI_12`), sur les demandes de fusion, et à la demande (*workflow_dispatch*).
Quand Actions est coupé dans le dépôt, la CI ne tourne pas. Lancez au moins la syntaxe et le test des règles avant chaque version.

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
| Code mort | `ajax/task_signature_form.php` absent, plus d'appel, une seule `openSignatureModal()` ; la carte *Signature déportée* ne lit plus `enable_remote_signature` ni `remote_allowed_users`. |
| Heure de signature | Les trois traitements posent le fuseau local avant leur première date ; le fuseau du serveur (UTC) n'est pas gardé quand GLPI ne gère pas les fuseaux. |
| Signature déportée | Pages du poste : module `bl` vérifié en JSON (`moduleOn('bl')`, 403 `module_disabled`), jamais le module `remote`. `device_poll_v2`, `device_submit_v2`, `device_refuse_v2`, `device_direct_sign` : 503 `remote_signature_disabled` après le contrôle du compte et avant toute écriture ; `device_checkin` et `device_send_invoice` ne lisent pas l'interrupteur. GLPI 12 : session temporaire partout, sauf pour `bl_sign`, `combined_sign` et `bl_transport_dispatch`. |
| CORS des tablettes | Aucun `device_*.php` ne lit l'en-tête `Origin` reçu ; tous appellent `PluginGestionApiAuth::sendCorsHeaders()`, qui suit `GLPI_API_CORS_ORIGIN`, sans `Access-Control-Allow-Credentials`. |
| Méthode des tablettes | Chaque `device_*.php` répond 405 `method_not_allowed` hors POST (hors GET ou HEAD pour `device_poll_v2`), après `sendCorsHeaders()` et avant `authenticateRequest()`. `device_direct_sign` ne le faisait pas avant la 1.8.9. |
| Refus au poste | `create_remote_signature.php` et `request_poll.php` : chaque refus (tableau `'ok' => false`) porte une phrase, `message` ou `error` déjà rédigé, dont le 503 `remote_signature_disabled` ; jamais le texte d'une exception dans la réponse. `scripts_gestion.js` ne construit plus le message avec la réponse brute (`'HTTP ' + res.status + ': ' + text`) : `postForm()` et `postJSON()` passent par `remoteHttpError()` et `remoteErrorText()`. |
| Listes d'utilisateurs | `PluginGestionConfig::userInList()` : entiers et chaînes de chiffres seulement ; liste vide ou illisible, ou pas d'utilisateur connecté : non. `canTrigger()` et le comptoir passent par elle. |
| Fonctions dans une méthode | Plus de `isCurrentUserAuthorized()` ; toute autre fonction nommée déclarée dans une fonction est gardée par `function_exists()` (sinon « Cannot redeclare » au second affichage). |
| Lier des documents | Les INSERT de `front/ticket.form.php` passent par une requête préparée (aucune variable entre apostrophes dans le texte SQL) ; le tracker est échappé dans le message affiché. Le comportement (tracker piégé venu de Sage) se vérifie sur le banc avec un faux Sage. |
| Bon déjà enregistré, hors accès | *Ajouter* (`front/survey.form.php`) appelle `canAccessBl()` avant « Document déjà existant » ; le scanner (`ajax/scan.php`) passe chaque bon trouvé par son numéro par `canAccessBl()` avant de le montrer, et ses deux requêtes lisent `entities_id`. |
| Contrôle départ | Chaque chemin de signature demande avant toute écriture ; le départ transporteur n'est jamais arrêté ; le plugin n'appelle que la façade `PluginControledepartPasserelle`, jamais ses tables. |
| GLPI à la racine du site | Les trois replis de `scripts_gestion.js` et la signature déportée (`RemoteSign`) prennent `CFG_GLPI.root_doc` même vide. |

La génération des PDF n'a pas de test automatique : elle se vérifie en signant de vrais bons sur le GLPI 12 de test
(bons fictifs MAIRIEEXEMPLE et CABINETDEMO) avant toute mise en production.

## Avant de pousser

- `php -l` sur les fichiers touchés et `node --check public/js/*.js` ;
- fins de ligne : tous les fichiers sont en LF (Unix) ; les garder ainsi, et contrôler avec `git ls-files --eol` ;
- monter `PLUGIN_GESTION_ASSETS_REV` si un fichier de `public/js` ou `public/css` change ;
- essai sur le GLPI 12 de test, puis report sur GLPI 11.

## Versions et releases

- Numéro dans `setup.php` (`PLUGIN_GESTION_VERSION`). Les migrations sont dans `install/update_*.php`, appelées par
  `hook.php`.
- Chaque version a sa section dans `CHANGELOG.md` ; la release en reprend le contenu.
- Tags : `gestion-<version>_glpi11` (GLPI 11) et `gestion-<version>_glpi12` (GLPI 12), depuis la 1.8.6. Avant :
  `gestion-GLPI_11-<version>` et `gestion-GLPI_12-<version>`.
- **Pas de changement de base** : la correction peut être republiée sous le même numéro (tag déplacé, notes
  complétées). **Changement de base** : nouvelle version, migration, nouvelle release.
- Le lien du plugin (`homepage`) mène au site de documentation.
