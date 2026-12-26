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
| `inc/config.class.php` | `PluginGestionConfig` : configuration, appareils, chiffrement du jeton Sage (GLPIKey), `userInList()` (un utilisateur dans une liste JSON des réglages : *Utilisateurs GLPI autorisés à déclencher* `RemoteSignatureUsers`, comptoir `CounterInvoiceUsers` ; seuls comptent les entiers et les chaînes de chiffres ; utilisateur de la session par défaut). |
| `inc/mail.class.php`, `inc/mailqueue.class.php` | Envoi des mails (avec pièce jointe en direct, sans pièce jointe par la file de GLPI) ; `PluginGestionMail::mailDefs()` décrit les modèles. |
| `inc/mailtemplate.class.php` | `PluginGestionMailtemplate` : présentation commune des mails, suivi des modèles (état, mise à jour, carte de la configuration), images d'un modèle intégrées aux envois directs. |
| `inc/offlinequeue.class.php` | Garde d'idempotence des rejeux hors ligne. |
| `inc/apiauth.class.php` | Authentification des endpoints (OAuth 2, legacy, appareils) ; module *Bons de livraison* (`requireBlModule()`) ; en-têtes CORS des `device_*` (`sendCorsHeaders()`, 1.8.9 : origine `GLPI_API_CORS_ORIGIN`, `*` par défaut, `Vary: Origin` pour une origine précise, jamais `Access-Control-Allow-Credentials`, préflight `OPTIONS` en 204). GLPI 12 : `authenticateRequest(false, true)` ouvre une session temporaire (aucune connexion enregistrée) ; seuls `bl_sign`, `combined_sign` et `bl_transport_dispatch` gardent une session enregistrée, parce qu'ils rejouent la page de traitement. |
| `inc/remotesign.class.php` | `PluginGestionRemoteSign` : contrôles de la signature déportée, communs au poste (`ajax/create_remote_signature.php`, `ajax/request_poll.php`, carte de `PluginGestionCri` et, depuis RP 3.3.8, celle de RP) et aux tablettes (`public/api/device_*.php`) : utilisateur autorisé, ticket lisible, droit *Signer* du compte de la tablette, demandes retenues dans la session, numéro de série, lecture des paramètres, refus journalisés. |
| `inc/scansearch.class.php`, `inc/userpref.class.php` | Scanner / recherche et préférences des boutons flottants. |
| `inc/linkeddoc.class.php` | `PluginGestionLinkeddoc` : onglet **Documents liés** d'un bon, bouton de la fiche, rappel dans la fiche d'un document (`pre_show_tab`), droit de modification exigé sur chaque lien (`pre_item_add`, `item_can`). Jumeau de `PluginRpLinkeddoc`. |
| `inc/depart.class.php` | `PluginGestionDepart` : lien facultatif avec le plugin Contrôle départ. Voir *Contrôle départ* plus bas. |
| `inc/logger.class.php` | Journal `plugin-gestion.log`. |
| `inc/signrequest.class.php` | `PluginGestionSignrequest` : liste native « Signatures à distance » (suivi des demandes), actions de masse *Relancer* et *Annuler la demande*, suppression définitive native des demandes closes (annulées, expirées, refusées). La logique reste dans `PluginGestionProof`. |
| `inc/proof.class.php` | `PluginGestionProof` : preuves de signature et signature à distance (dossier de preuve, journal chaîné, page du client `public/sign.php`, rejeu du traitement une fois le bon signé, onglet **Preuve** de la fiche d'un bon, colonne **Preuve** de la liste, lignes cliquables de l'historique, tâche automatique `esign`). |
| `front/` | Pages : liste et fiche (`survey*.php`), traitements (`traitement*.php`, `sign_bl.core.php`), client Sage (`SageApi.php`), doc API, configuration. |
| `ajax/` | Formulaire de signature (`cri.php`), recherche des PDF, association, scanner, signature déportée, contexte de la signature à l'ajout de tâche. |
| `public/js/` | `scripts_gestion.js` (fenêtre, signature, tablette, tâche, planning), `fab_gestion.js` (boutons flottants), `gestion_outbox.js` (file hors ligne). Adresse du plugin dans `scripts_gestion.js` : `window.GLPI_PLUG_GESTION` posé par la page (puis `window.GLPI_PLUG_RP` pour la signature déportée), sinon `CFG_GLPI.root_doc` + `/plugins/gestion`, `root_doc` vide compris (GLPI servi à la racine du site) ; `/glpi/plugins/gestion` seulement sans `CFG_GLPI.root_doc`. |
| `public/api/` | Endpoints des applications (voir le [guide administrateur](../administrateur/api.md)). |
| `view_pdf.php` | Aperçu d'un PDF de Sage, par jeton temporaire (secret de `_plugin_gestion_pdf_secret()`, `setup.php`) ou session GLPI. En session : droit `plugin_gestion_survey` ou `plugin_gestion_sign` en lecture, puis accès au bon. Bon présent dans `glpi_plugin_gestion_surveys` (recherché par `bl_number`, `url_bl` ou `bl`) : au moins une ligne doit passer `PluginGestionCri::canAccessBl()` (ticket lisible, ou entité du bon). Bon inconnu : `plugin_gestion_survey` Créer ou Mettre à jour, ou `plugin_gestion_add` Mettre à jour. Refus : 403 et ligne WARN `[view_pdf]` dans `plugin-gestion.log`. Numéro de bon au format `^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$`. |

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
| `item_add` (Ticket) | Association automatique des numéros de bon du ticket, si `PluginGestionTicket::canAutoAssociateBl()` (interface `central` et `plugin_gestion_survey` ou `plugin_gestion_sign` en lecture). |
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
    T->>T: contrôle : droit Signer (ou droit du rapport RP, avec rapport), ticket lisible (ou entité du bon, bon seul), DOC = bon contrôlé
    T->>S: PDF d'origine (téléchargement Sage ou fichier local)
    T->>T: FPDI : signature, nom, date, technicien sur la dernière page
    T->>T: fusion (bons + rapport RP + pièces jointes)
    T->>F: <dossier>/<entité>/<année>/<mois>/ (création du dossier, arrêt en cas d'échec)
    T->>G: Document GLPI (entité du ticket, à défaut du bon, non récursif) rattaché au ticket, bons marqués signés
    T->>G: mail client, GED, comptoir (selon la configuration)
    T-->>N: PDF affiché ou retour au ticket
```

### Signature déportée

```mermaid
sequenceDiagram
    participant P as Poste (fenêtre de signature)
    participant G as GLPI (remote_sign_requests)
    participant Tab as Tablette (application)
    P->>G: create_remote_signature (tablette choisie) : utilisateur autorisé, ticket lisible
    G->>G: id de la demande retenu dans la session du poste
    loop toutes les 2 s, 8 min au plus
        P->>G: request_poll (seulement une demande retenue dans sa session)
    end
    Tab->>G: device_poll_v2 (compte avec Signer : demande d'un ticket lisible)
    Tab->>G: device_submit_v2 (signature) ou device_refuse_v2 (ticket lisible)
    G-->>P: signature reçue → cadre rempli
    P->>P: validation par le technicien (même traitement)
```

La fenêtre RP (rapport d'intervention) affiche la même carte et appelle les mêmes pages de Gestion, avec
`scripts_gestion.js`. Depuis RP 3.3.8, elle l'affiche avec la même règle : `pluginRpGestionUsable()` (Gestion actif,
module *Bons de livraison* allumé), puis `PluginGestionRemoteSign::canTrigger()`, appelée derrière `method_exists` ;
pour un Gestion plus ancien, RP relit lui-même `RemoteSignatureOn` et `RemoteSignatureUsers`. RP fonctionne sans
Gestion. La fenêtre RP ne pose `window.GLPI_PLUG_RP` et ne charge `scripts_gestion.js` que si
`pluginRpGestionUsable()` (RP 3.3.8), comme `setup.php` de Gestion n'enregistre ce script que module *Bons de
livraison* allumé. Avant, elle le chargeait dès que Gestion était actif : module coupé, le script lançait à
l'ouverture d'un ticket un appel à `ajax/auto_associate_bl.php`, refusé (403) et sans effet.

Interrupteurs (1.8.9) : module *Bons de livraison* coupé, les pages du poste et les `device_*` répondent 403
`module_disabled` ; *Activer la signature déportée* (`RemoteSignatureOn`) à 0, les pages du poste, `device_poll_v2`,
`device_submit_v2`, `device_refuse_v2` et `device_direct_sign` répondent 503 `remote_signature_disabled`, sans rien
écrire. `device_checkin` (enregistrement des tablettes) et `device_send_invoice` (scan envoyé par mail, réglage
`InvoiceMail`) ne lisent pas cet interrupteur. Le module *Signature à distance* n'entre pas en compte.

Refus au poste (1.8.9) : chaque réponse d'erreur des deux pages porte une phrase en français, dans `message` (celles
de `PluginGestionRemoteSign::refuse()` l'avaient déjà) ou dans `error` quand il est déjà rédigé (« ID ticket
manquant »…). Les codes `error` et les statuts HTTP ne changent pas. Dans `create_remote_signature.php`, une
exception renvoie 500 `Erreur serveur` avec un message générique ; son texte va dans `plugin-gestion.log`, plus dans
la réponse. Dans `scripts_gestion.js`, `postForm()` et `postJSON()` passent toute réponse non 2xx à
`remoteHttpError()`. Le message affiché, dans l'ordre : `message` ; la phrase d'un code connu (`REMOTE_ERROR_TEXT`) ;
`error` s'il contient une espace ; sinon « Erreur du serveur (HTTP n). ». Une réponse qui n'est pas du JSON n'est
jamais affichée (en 401 ou 403 : « Session expirée ou accès refusé : rechargez la page »). Le corps brut et le statut
partent dans `console.error`. Avant, le message était `'HTTP ' + res.status + ': ' + text`.

### Hors ligne

`gestion_outbox.js` intercepte l'envoi du formulaire, le tente, et ne le met en file (IndexedDB, base partagée avec
le jumeau `rp_outbox.js` de RP) que s'il échoue. Le rejeu est la même requête vers la même URL, à la première page GLPI
ouverte. Côté serveur, `PluginGestionOfflinequeue` réserve l'identifiant du rejeu : un rejeu dont la première tentative
avait abouti ne signe pas une seconde fois.

## Contrôle départ

`PluginGestionDepart` est le seul endroit qui parle au plugin Contrôle départ, et seulement à sa classe
`PluginControledepartPasserelle`. Plugin absent, désactivé ou trop ancien : rien ne change.

| Chemin | Avant la signature | Après |
|---|---|---|
| `front/traitement.php`, `traitement_combined.php`, `traitement_combined_multi.php` | `controlerEnvoi()`, avant toute écriture | `enregistrerSortie()` |
| `public/api/bl_sign.php`, `combined_sign.php` | `avantSignature()` : 403 `controle_depart` | par le traitement rejoué |
| Demande à distance | `controlerEnvoi()` ; plusieurs bons : ceux qui ne sont pas prêts sont laissés de côté. Page du client et relance : `demandeBloquee()` | `enregistrerSortie()`, mode `distance` |
| Tablette | `refusTablette()` à la création et à la lecture | par la fenêtre du poste |
| Départ transporteur (`transport_dispatch`) | aucun contrôle | `enregistrerSortie()`, mode `transporteur` |
| Action de masse « Signé = Oui » | `blocage()`, bon par bon | `enregistrerSortie()`, mode `manuel` |
| Bon ajouté ou rattaché déjà signé | aucun contrôle | `archiver()` |
| `device_direct_sign.php` | aucun contrôle : la ligne écrite n'est relue par aucun écran et ne signe aucun bon | rien |

**Quatre signatures ne sont jamais refusées**, parce qu'elles existent déjà : `sign_replayed` (sauf pour une demande à distance,
qui n'a encore rien recueilli), le rejeu d'une signature à distance (`PLUGIN_ESIGN_CONTEXT`), une signature donnée sur la
tablette à la demande de cette session depuis moins d'une heure (relue en base, une seule fois), le départ transporteur.

**Le refus** est un 403 en JSON (`error: controle_depart`, `message`, `csrf`) pour un `fetch`, et un retour au ticket avec le
message sinon. `gestion_outbox.js` le reconnaît à son code, renouvelle le jeton et affiche la phrase dans la carte. Les autres 403
sont traités comme avant.

**Le numéro de série** se lit dans le PDF d'origine du bon, au plus 8 Mo, et le texte est gardé en cache. Un bon illisible devient
« non vérifiable » : il ne bloque pas pour cette raison.

**Rapport et bon ensemble** : un seul contrôle avant les deux, et Gestion enregistre le départ.

**Demande de signature** (tablette, à distance) : `marquer()` note, à sa création, si elle vient d'un compte de l'atelier
(`cd_par_atelier`, toujours écrit par le serveur). Relue ensuite, elle se juge avec cette note, jamais avec le compte de la tablette.

## Contrôles d'accès

Depuis la 1.8.9, chaque point d'entrée vérifie le droit **et** l'accès au bon.
`PluginGestionCri::canAccessBl($bl)` est vrai si le ticket du bon est lisible (`Ticket::can(READ)`), sinon si
l'entité du bon est accessible (`Session::haveAccessToEntity()`).

| Point d'entrée | Contrôle |
|---|---|
| `ajax/cri.php` (fenêtre de signature) | `PluginGestionCri::canOpenSignForm()` et `canAccessBl()` ; le ticket n'est passé au formulaire que s'il est lisible. |
| `front/traitement.php` | `canAccessBl()` et `plugin_gestion_sign` CREATE (sauf demande à distance, rejeu d'une signature à distance, départ par transporteur avec son jeton de session) ; le `DOC` posté doit être le `bl` du bon contrôlé. |
| `front/traitement_combined.php`, `traitement_combined_multi.php` | Ticket lisible, et `plugin_gestion_sign` CREATE ou droit de produire le rapport RP (`canProduceRpReport()`, pas pour `bl_only`). |
| `public/api/bl_sign.php`, `combined_sign.php`, `bl_transport_dispatch.php` | `plugin_gestion_sign` CREATE et `canAccessBl()` pour le compte de la session ouverte par le jeton : 403 `missing_sign_right` ou `bl_access_denied`. |
| Crochet `item_add` (Ticket), `ajax/auto_associate_bl.php` | `PluginGestionTicket::canAutoAssociateBl()`, vérifié en tête de `autoAssociateBl()` ; l'endpoint répond 403 `forbidden`. |
| `PluginGestionTicket::displayTabContentForItem()` | Module `bl` allumé et `plugin_gestion_sign` READ : `ajax/common.tabs.php` ne repasse pas par `getTabNameForItem()`. |
| `ajax/task_signature_context.php` | Ticket lisible, et `plugin_gestion_sign` ou `plugin_gestion_survey` en lecture, ou utilisateur de *Technicien(s) autorisé(s)*. |
| `front/charger_dropdown.php` | `plugin_gestion_add` READ ou UPDATE, puis ticket lisible. |
| `ajax/ajax_search_pdf.php` | `plugin_gestion_survey` READ, CREATE ou UPDATE. En mode *Local*, seulement les PDF de `_plugins/gestion/Documents` (sans sous-dossier) : la liste ne sert qu'à l'ajout. |
| `front/survey.form.php` (ajout), `ajax/quick_add_survey_form.php` | `plugin_gestion_survey` CREATE ou UPDATE ; ticket donné modifiable (`Ticket::can(UPDATE)`), le bon prend son entité ; sinon une entité active (ajout rapide : l'entité active de l'utilisateur quand l'appelant envoie 0). *Local* : un PDF existant de `_plugins/gestion/Documents`, Document dans l'entité du bon, `is_recursive = 0`. *Sage* : numéro au format strict ; `parseDocument()` en échec = refus avec message (« introuvable ou illisible »), pas d'erreur 500. Bon déjà connu : renvoyé (id, état, lien de la fiche) seulement s'il passe `canAccessBl()` ; sinon, dans les deux, « Ce BL est déjà enregistré pour un ticket ou un client auquel vous n'avez pas accès. », sans id (fiche : message d'erreur et retour au formulaire ; ajout rapide : 409). Refus notés dans `plugin-gestion.log`. |
| `ajax/scan.php` (bouton *Scanner / Rechercher*) | Un bon trouvé par son numéro (`BL…` ou chiffres seuls) n'est renvoyé (nom, état, ticket, id) que s'il passe `canAccessBl()`, depuis la 1.8.9. Sinon il est sauté ; pour un numéro exact, la réponse porte « Ce BL est déjà enregistré pour un ticket ou un client auquel vous n'avez pas accès. » et Sage n'est pas interrogé. |
| `PluginGestionSurvey::prepareInputForUpdate()` | Action de masse *Modifier* et API de GLPI : `FILE_FIELDS` (`doc_id`, `doc_url`, `url_bl`, `bl`, `bl_number`, `save`) toujours retirés ; sans `plugin_gestion_sign` CREATE, `SIGN_FIELDS` (`signed`, `doc_date`, `users_id`, `users_ext`, `tech_ext`, `completion_type`, `transport_*`) aussi (refus s'il ne reste rien) ; nouvelle entité active, nouveau ticket modifiable. Hors session et en tâche automatique, pas de contrôle ; les traitements du plugin écrivent ces colonnes en SQL direct. |
| `PluginGestionSurvey::prepareInputForAdd()` | `add()` en session utilisateur (API de GLPI) : refusé. Aucun écran n'y passe : la fiche, l'ajout rapide, *Lier des documents* et la signature insèrent en SQL après leurs contrôles. *Lier des documents* (`front/ticket.form.php`) passe par une requête préparée (`DBmysql::prepare()` + `executeStatement()`) : le tracker vient du PDF de Sage et n'entre jamais dans le texte SQL. |
| `PluginGestionProof::requestForBl()` | Garde le premier bon trouvé qui passe `canAccessBl()`, y compris par son nom. |
| `PluginGestionProof::showPendingForTicket()` | `canFollow()`, `canRemote()` ou droit de l'onglet (`plugin_gestion_sign` READ). |
| `ajax/create_remote_signature.php`, `ajax/request_poll.php` (signature déportée, poste) | `PluginGestionHub::moduleOn('bl')` (403 JSON `module_disabled`, depuis la 1.8.9 ; avant, `checkModule('remote')`, en HTML), `RemoteSignatureOn` (503 `remote_signature_disabled`), puis `PluginGestionRemoteSign::canTrigger()` (`RemoteSignatureOn` et utilisateur dans `RemoteSignatureUsers`, lu par `PluginGestionConfig::userInList()` ; 403 `remote_not_authorized`), puis `canReadTicket()` (`Ticket::can(READ)`, 403 `ticket_access_denied`). La demande créée ou reprise est retenue dans `$_SESSION['plugin_gestion_remote_sign']` (12 h, 50 au plus) : `request_poll.php` ne lit que celle-là, jamais une ligne de `device_direct_sign` ni la demande d'une autre session. La carte de `PluginGestionCri` s'affiche avec le même `canTrigger()`, s'il y a au moins une tablette active. |
| `public/api/device_*.php` (tablettes) | `PluginGestionApiAuth::requireBlModule()` (403 `module_disabled`, avant les en-têtes CORS) et `sendCorsHeaders()`, puis la méthode, avant l'authentification (405 `method_not_allowed` : POST, ou GET et HEAD pour `device_poll_v2` ; `device_direct_sign` depuis la 1.8.9, qui traitait avant toute méthode comme un POST), puis `PluginGestionRemoteSign::deviceAccountDenied()` : `plugin_gestion_sign` CREATE pour le compte du jeton (403 `missing_sign_right`) ; `validSerial()` sur `X-Device-Serial` (190 caractères, UTF-8, sans caractère de contrôle ; 400 `invalid_serial`). `device_poll_v2`, `device_submit_v2`, `device_refuse_v2` et `device_direct_sign` : `RemoteSignatureOn` à 0, 503 `remote_signature_disabled`, juste après le contrôle du compte, avant toute lecture du corps et toute écriture (1.8.9 pour les trois derniers) ; pas `device_checkin` ni `device_send_invoice`. `device_poll_v2` ne transmet que la plus récente des 20 dernières demandes en attente dont le ticket est lisible (les autres : `noteHiddenRequest()`, une ligne WARN par demande et par compte) ; `device_submit_v2` et `device_refuse_v2` exigent le ticket lisible ; `device_direct_sign` : ticket lisible, ou bon connu qui passe `canAccessBl()` (403 `bl_access_denied`), référence invalide 400 `invalid_reference`. « Ticket lisible » = `canReadTicket()` = `Ticket::can($id, READ)`, sans repli sur l'entité : le compte de la tablette a besoin du droit `ticket` READALL (*Voir tous les tickets*), `plugin_gestion_sign` ne suffit pas. Paramètres lus par `str()` / `int()` : un tableau vaut vide ; nom et adresse du signataire par `signerText()` (191 caractères, taille des colonnes : nom coupé, adresse trop longue vidée). Refus : `refuse()`, ligne WARN `[remote-sign]` neutralisée (`neutral()` : 200 caractères, caractères de contrôle remplacés par `?`). |

Le secret des jetons d'aperçu vient d'une seule fonction, `_plugin_gestion_pdf_secret()` (`setup.php`) : constante
ou variable d'environnement `GLPI_PDF_PREVIEW_SECRET`, sinon dérivé de la clé de GLPI (`GLPIKey`), sinon vide (tout
jeton refusé). `inc/cri.class.php` et `public/api/bl_prepare.php` l'appellent aussi. `front/SageApi.php` n'envoie à
Sage qu'un numéro au format strict, encodé par `rawurlencode()`.

## L'accueil et ses modules

`front/index.php` est la page de l'entrée **Gestion → Bons de livraison**. `PluginGestionHub` (gabarit commun avec
RP) décrit les modules et leurs pages, avec le droit de chacune ; le même tableau construit l'accueil (compteurs, une
carte par module), la barre *Accueil* en haut de chaque page et l'entrée du menu (`PluginGestionMenu::getMenuContent()`).

| Module | Pages et gestes | Visible si |
|---|---|---|
| **Bons de livraison** | *Tous les BL* (`survey.php`), *Ajouter un BL* (`survey.form.php`), *Signature BL* (`survey.php?signature_bl=1`) | interrupteur `module_bl` (`glpi_configs`, contexte `plugin:gestion`), `plugin_gestion_survey` → Lecture ; Créer pour les deux gestes |
| **Signature à distance** | *Demandes envoyées* (`signrequest.php`) | module des bons allumé, interrupteur `enabled_gestion` (contexte `plugin:esign`, propre à Gestion depuis la 1.8.7) et droit `plugin_gestion_esign` → Lecture |

`PluginGestionHub::moduleOn()` lit les interrupteurs ; `checkModule()` refuse, en tête de chaque page et appel AJAX,
celles d'un module coupé ; `PluginGestionApiAuth::requireBlModule()` fait de même pour l'API de l'application et de la
tablette (réponse 403 `module_disabled`). Les deux pages du poste de la signature déportée testent `moduleOn('bl')` et
répondent de même en JSON, que la carte affiche (depuis la 1.8.9 ; avant, `checkModule('remote')` renvoyait une page
d'erreur HTML). `setup.php` n'enregistre ni onglets, ni scripts, ni boutons, ni menu quand **Bons de livraison** est
coupé. RP (`pluginRpGestionUsable()`) et Print Gestion (`PluginPrintgestionTracking::isGestionUsable()`) lisent aussi
`moduleOn('bl')`.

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
