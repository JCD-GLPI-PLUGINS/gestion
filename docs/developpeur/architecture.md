---
title: Architecture
parent: Documentation développeur
nav_order: 1
---

# Architecture

## Fichiers

| Dossier / fichier | Rôle |
|---|---|
| `setup.php` | Version, révision des assets, fonctions utilitaires (numéro de bon, source locale d'un bon, réparation des documents GLPI, URL d'aperçu signée, fuseau des dates de signature `pluginGestionUseLocalTime()`), crochets. |
| `hook.php` | Installation, migrations (`install/update_*.php`), désinstallation. |
| `inc/menu.class.php`, `inc/hub.class.php` | `PluginGestionMenu` (entrée du menu) et `PluginGestionHub` : accueil en modules (`front/index.php`), compteurs, barre *Accueil* des pages, une option du menu par page, boutons du haut **+ Ajouter** / **Signature BL** selon les droits. Gabarit commun avec RP. |
| `inc/survey.class.php` | `PluginGestionSurvey` : le bon (liste, fiche, options de recherche, colonnes par défaut, action de masse *Faire signer à distance* déléguée à `PluginGestionProof::blMassForm()` / `blMassProcess()`). |
| `inc/ticket.class.php` | `PluginGestionTicket` : onglet **Signatures (BL)** du ticket, bandeau *Étape suivante*, purge, association automatique. |
| `inc/ticketconfig.class.php` | Section *Gestion des documents liés non signé(s)* du formulaire du ticket (`post_item_form`). |
| `inc/cri.class.php` | `PluginGestionCri` : rendu du formulaire de signature (choix Rapport / BL, liste à cocher, cartes tablette, comptoir, mail). |
| `inc/config.class.php` | `PluginGestionConfig` : configuration, appareils, chiffrement du jeton Sage (GLPIKey). |
| `inc/mail.class.php`, `inc/mailqueue.class.php` | Envoi des mails (avec pièce jointe en direct, sans pièce jointe par la file de GLPI). |
| `inc/offlinequeue.class.php` | Garde d'idempotence des rejeux hors ligne. |
| `inc/apiauth.class.php` | Authentification des endpoints (OAuth 2, legacy, appareils). |
| `inc/scansearch.class.php`, `inc/userpref.class.php` | Scanner / recherche et préférences des boutons flottants. |
| `inc/linkeddoc.class.php` | `PluginGestionLinkeddoc` : onglet **Documents liés** d'un bon, bouton de la fiche, rappel dans la fiche d'un document (`pre_show_tab`), droit de modification exigé sur chaque lien (`pre_item_add`, `item_can`). Jumeau de `PluginRpLinkeddoc`. |
| `inc/logger.class.php` | Journal `plugin-gestion.log`. |
| `inc/signrequest.class.php` | `PluginGestionSignrequest` : liste native « Signatures à distance » (suivi des demandes), actions de masse *Relancer* et *Annuler la demande*, suppression définitive native des demandes closes (annulées, expirées, refusées). La logique reste dans `PluginGestionProof`. |
| `inc/proof.class.php` | `PluginGestionProof` : preuves de signature et signature à distance (dossier de preuve, journal chaîné, page du client `public/sign.php`, rejeu du traitement une fois le bon signé, onglet **Preuve** de la fiche d'un bon, colonne **Preuve** de la liste, lignes cliquables de l'historique, tâche automatique `esign`). |
| `front/` | Pages : liste et fiche (`survey*.php`), traitements (`traitement*.php`, `sign_bl.core.php`), client Sage (`SageApi.php`), doc API, configuration. |
| `ajax/` | Formulaire de signature (`cri.php`), recherche des PDF, association, scanner, signature déportée, contexte de la signature à l'ajout de tâche. |
| `public/js/` | `scripts_gestion.js` (fenêtre, signature, tablette, tâche, planning), `fab_gestion.js` (boutons flottants), `gestion_outbox.js` (file hors ligne). |
| `public/api/` | Endpoints des applications (voir le [guide administrateur](../administrateur/api.md)). |
| `view_pdf.php` | Aperçu d'un PDF de Sage, par jeton temporaire ou session GLPI. |

## Crochets GLPI

| Crochet | Effet |
|---|---|
| `csrf_compliant` | GLPI 11 seulement. |
| `secured_fields` | `glpi_plugin_gestion_configs.SageToken` : GLPI rechiffre le jeton s'il change de clé. |
| `change_profile` | Recharge les droits du plugin. |
| `Firewall::addPluginStrategyForLegacyScripts` + `SessionManager::registerPluginStatelessPath` | Endpoints `public/api/*`, `view_pdf.php` et page du client `public/sign.php` sans contrôle de session par le pare-feu. |
| `registerClass` | Onglets : Profil, Ticket, Configuration, Préférences (boutons flottants, sans RP), fiche d'un bon (`PluginGestionProof`). |
| `add_css`, `add_javascript`, `add_header_tag` | Scripts sur toutes les pages, déclaration de la file hors ligne et des boutons flottants (balises `<meta>`). |
| `menu_toadd` | **Gestion → Bons de livraison** (`PluginGestionMenu`, dont `getMenuContent()` rend celui de `PluginGestionHub`). |
| `post_item_form` (Ticket) | Section des documents liés dans le formulaire du ticket. |
| `item_add` (Ticket) | Association automatique des numéros de bon du ticket. |
| `config_page` | Lien depuis Configuration → Plugins. |
| `plugin_gestion_addDefaultWhere` | Liste *Signatures à distance* : une ligne par document, sans les enveloppes ni les envois en préparation. |

## Flux

### Choisir ce que le client signe

```mermaid
flowchart TD
    A["Porte d'entrée<br/>(onglet, bandeau, planning,<br/>bouton flottant, tâche)"] --> B["gestion_loadCriForm()<br/>→ ajax/cri.php"]
    B --> C{"Plugin RP actif ?"}
    C -- "non" --> BL["Bons seuls"]
    C -- "oui" --> D{"Rapport déjà signé<br/>et à jour ?"}
    D -- "non" --> BOTH["Rapport + BL<br/>(défaut)"]
    D -- "oui" --> BLR["BL seul (défaut),<br/>rapport joint si réglé"]
    BOTH --> M["traitement_combined_multi.php"]
    BLR --> M
    BL --> T["traitement.php<br/>ou combined_multi (plusieurs bons)"]
```

`PluginGestionCri::defaultCombinedMode()` tranche, en s'appuyant sur RP (`PluginRpCridetail::getSignedTypes()`,
`countChangesSinceReport()`) : un rapport est périmé dès qu'une tâche ou un suivi a été créé ou modifié après lui
(tolérance de 30 secondes). Tous les bons en attente sont précochés, sauf si l'appel désigne un bon précis
(`one_bl`).

### Signer et ranger

```mermaid
sequenceDiagram
    participant N as Navigateur
    participant T as traitement*.php
    participant S as Source (Sage / dossier local)
    participant F as files/_plugins/gestion
    participant G as GLPI (documents, mails)
    N->>T: POST (nom, signature PNG, photos, PDF joint, bons cochés)
    T->>S: PDF d'origine (téléchargement Sage ou fichier local)
    T->>T: FPDI : signature, nom, date, technicien sur la dernière page
    T->>T: fusion (bons + rapport RP + pièces jointes)
    T->>F: <dossier>/<entité>/<année>/<mois>/ (création du dossier, arrêt en cas d'échec)
    T->>G: Document GLPI rattaché au ticket, bons marqués signés
    T->>G: mail client, ZenDoc, comptoir (selon la configuration)
    T-->>N: PDF affiché ou retour au ticket
```

### Signature déportée

```mermaid
sequenceDiagram
    participant P as Poste (fenêtre de signature)
    participant G as GLPI (remote_sign_requests)
    participant Tab as Tablette (application)
    P->>G: create_remote_signature (tablette choisie)
    loop toutes les 2 s, 8 min au plus
        P->>G: request_poll
    end
    Tab->>G: device_poll_v2 (demandes en attente)
    Tab->>G: device_submit_v2 (signature) ou device_refuse_v2
    G-->>P: signature reçue → cadre rempli
    P->>P: validation par le technicien (même traitement)
```

### Hors ligne

`gestion_outbox.js` intercepte l'envoi du formulaire, le tente, et ne le met en file (IndexedDB, base partagée avec
le jumeau `rp_outbox.js` de RP) que s'il échoue. Le rejeu est la même requête vers la même URL, à la première page GLPI
ouverte. Côté serveur, `PluginGestionOfflinequeue` réserve l'identifiant du rejeu : un rejeu dont la première tentative
avait abouti ne signe pas une seconde fois.

## L'accueil et ses modules

`front/index.php` est la page de l'entrée **Gestion → Bons de livraison**. `PluginGestionHub` (gabarit commun avec
RP) décrit les modules et leurs pages, avec le droit de chacune ; le même tableau construit l'accueil (compteurs, une
carte par module), la barre *Accueil* en haut de chaque page et l'entrée du menu (`PluginGestionMenu::getMenuContent()`).

| Module | Pages et gestes | Visible si |
|---|---|---|
| **Bons de livraison** | *Tous les BL* (`survey.php`), *Ajouter un BL* (`survey.form.php`), *Signature BL* (`survey.php?signature_bl=1`) | interrupteur `module_bl` (`glpi_configs`, contexte `plugin:gestion`), `plugin_gestion_survey` → Lecture ; Créer pour les deux gestes |
| **Signature à distance** | *Demandes envoyées* (`signrequest.php`) | module des bons allumé, interrupteur `enabled_gestion` (contexte `plugin:esign`, propre à Gestion depuis la 1.8.7) et droit `plugin_gestion_esign` → Lecture |

`PluginGestionHub::moduleOn()` lit les interrupteurs ; `checkModule()` refuse, en tête de chaque page et appel AJAX,
celles d'un module coupé ; `PluginGestionApiAuth::requireBlModule()` fait de même pour l'API de l'application et de
la tablette (réponse 403 `module_disabled`). `setup.php` n'enregistre ni onglets, ni scripts, ni boutons, ni menu
quand **Bons de livraison** est coupé. RP (`pluginRpGestionUsable()`) et Print Gestion
(`PluginPrintgestionTracking::isGestionUsable()`) lisent aussi `moduleOn('bl')`.

**+ Ajouter** et **Signature BL** sont les liens `add` et `Signature BL` de l'entrée du menu : ils restent en haut de
toutes les pages du plugin, pour qui peut créer. Les pages ne passent pas d'option à `Html::header()` (`headerOption()`
rend une chaîne vide) : le fil d'Ariane s'arrête à *Bons de livraison*, sans quoi ces boutons passent sur deux lignes ;
la barre du module dit sur quelle page on est. Les compteurs des bons (`blStatCards()`) servent à l'accueil et à la
liste. GLPI garde le menu en session : `refreshMenu()` refait celui qui ne porte pas la révision `MENU_REV` (clé
`plugin_gestion_hub` de l'entrée).

## Signature à distance et envoi groupé

Le moteur des preuves et de la signature à distance (`PluginGestionProof`, `PluginGestionSignrequest`,
`public/sign.php`) est celui de RP, rendu pour chaque plugin depuis un gabarit commun ; les réglages (contexte
`plugin:esign`) sont partagés. Une demande garde de quoi rejouer le traitement du bon une fois le client signé
(`target`, `payload`).

L'action de masse **Faire signer à distance** de la liste des bons (`PluginGestionSurvey`, déléguée à
`PluginGestionProof::blMassForm()` et `blMassProcess()`) regroupe les bons par client avec `blPlan()` : bon non
signé, ticket accessible, aucune demande en attente sur le ticket, demandeur avec une adresse de client hors des
domaines exclus. Chaque bon devient une demande `draft` rattachée à l'enveloppe de son client (`addToGroup()` ;
enveloppe `kind = 'group'`, lien par `group_id`), puis `jobSend()` envoie un seul mail par client. La suite (page du
client, signature document par document, clôture de l'enveloppe par `groupCheck()`, relances et expiration par la
tâche `esign`) est celle de RP : documentation de RP, page *Architecture*, partie *L'envoi groupé*.

## Relation avec le plugin RP

Gestion fonctionne seul. Avec RP, il délègue : le formulaire de rapport de RP héberge la liste des bons en mode
combiné, le bandeau *Étape suivante* et les boutons flottants sont ceux de RP, et la file hors ligne est commune. Les
appels vers RP sont gardés par `class_exists` / `method_exists`, pour un RP absent ou ancien.
