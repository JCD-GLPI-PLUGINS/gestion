---
title: API et applications
parent: Guide administrateur
nav_order: 5
---

# API et applications

Les applications mobiles (application du technicien, application de signature des tablettes) parlent à GLPI par des
**points d'entrée** du plugin, dans `plugins/gestion/public/api/`.

## Prérequis

- Au moins une **API de GLPI** activée (Configuration → Générale → API) : l'API High-Level (OAuth 2) ou l'API legacy.
  La carte *Gestion* de la configuration montre leur état.
- Un **compte GLPI** par application, avec les droits du plugin : l'API agit au nom de cet utilisateur. Pour signer
  (`bl_sign.php`, `combined_sign.php`) ou envoyer par transporteur (`bl_transport_dispatch.php`), son profil doit
  avoir **Documents à signer → Signer**, et le compte doit pouvoir lire le ticket du bon ou avoir accès à l'entité du
  bon. Sinon, réponse 403 `missing_sign_right` ou `bl_access_denied`, et rien n'est signé (depuis la 1.8.9).
- Pour **préparer** un bon (`bl_prepare.php` : recherche, puis enregistrement du bon choisi), son profil doit avoir
  en plus **Gestion → Créer** ou **Mettre à jour**, sur les entités des clients (voir plus bas).
- Pour **lire** les bons d'un ticket (`ticket_bls.php`) ou le tracker d'un bon (`bl_tracker.php`), il faut un droit
  sur les bons (*Gestion* en Lecture, Créer ou Mettre à jour, ou *Documents à signer* en Lecture ou Signer), sinon
  403 `missing_gestion_right`. `ticket_bls.php` demande aussi de pouvoir lire le ticket (403 `ticket_access_denied`) ;
  `bl_tracker.php` refuse le bon d'un client que le compte ne voit pas (403 `bl_access_denied`).
- Pour une **tablette de signature déportée** (`device_*.php`), son profil doit avoir **Documents à signer →
  Signer** (sinon 403 `missing_sign_right`, depuis la 1.8.9) **et** le droit de GLPI **Voir tous les tickets**
  (onglet *Assistance* du profil, ligne *Tickets*), sur les entités de ses clients. La tablette ne reçoit, ne signe
  et ne refuse que les demandes des tickets que son compte peut lire : sans ce droit, elle ne reçoit aucune demande
  (voir *Tablettes : signature déportée*, plus bas).
- **Lire un ticket**, pour GLPI : avoir accès à l'entité du ticket et, en plus, **Voir tous les tickets** (ou
  *Voir mes tickets* pour un ticket dont le compte est demandeur ou observateur, *Voir tickets assignés* pour un
  ticket qui lui est attribué). *Documents à signer → Signer* ne le donne pas, le droit de modifier les tickets non
  plus.

En résumé, le profil du compte d'une application de signature :

- **Gestion → Créer** (ou Mettre à jour) et **Documents à signer → Signer** ;
- dans *Tickets* (onglet *Assistance* du profil) : **Voir tous les tickets** si l'application lit les bons d'un
  ticket ou sert de tablette de signature déportée, et le droit de **modifier les tickets** si elle donne le ticket
  du bon ;
- les **entités** de ses clients (récursives si besoin).

Un bon reste à l'entité de son ticket, ou à l'entité active du compte : un compte limité à ses clients ne voit ni ne
signe les bons des autres. Le compte d'une tablette qui ne fait que la signature déportée a besoin de **Documents à
signer → Signer**, de **Voir tous les tickets** et des entités de ses clients.

Deux façons de s'authentifier :

| Méthode | Comment |
|---|---|
| **OAuth 2** (recommandée) | Jeton *Bearer* obtenu auprès de GLPI, lié à un utilisateur (*grant_type* `password` ou `authorization_code`). |
| **Legacy** | En-têtes `App-Token` et `user_token` (jeton personnel de l'utilisateur), ou `Session-Token`. |

Les tablettes envoient en plus leur numéro de série (`X-Device-Serial`) : une tablette bannie est refusée, de même
qu'un numéro de plus de 190 caractères ou avec un caractère de contrôle (400 `invalid_serial`).

## La documentation intégrée

Le bouton **Voir la documentation API** de la configuration ouvre une page qui détaille chaque point d'entrée, les
champs attendus, des exemples JSON, et un **outil de test** : il génère un script PowerShell qui s'authentifie et
appelle l'API sur un bon de test.

## Les points d'entrée

| Point d'entrée | Rôle |
|---|---|
| `bl_prepare.php` | Prépare un bon pour la signature : recherche, informations, options. |
| `bl_sign.php` | Enregistre la signature (nom, adresse mail, image) et produit le PDF, comme le formulaire. |
| `combined_sign.php` | Bon et rapport (plugin RP) en un appel : modes `auto`, `bl`, `report`, `both`. |
| `ticket_bls.php` | Les bons d'un ticket (numéros, état, date, lien d'aperçu). Le ticket doit être lisible par le compte. |
| `bl_tracker.php` | Le numéro de suivi (tracker) lu dans un bon de Sage. Un bon déjà enregistré doit être visible du compte (ticket ou entité). |
| `bl_transport_dispatch.php` | Bon envoyé par transporteur : appose « Envoyé par transporteur », archive et transmet à ZenDoc. Un bon déjà signé est ignoré ; un identifiant de requête évite les doublons. Demande le même droit que la signature. |
| `device_checkin.php` | Une tablette se signale (enregistrement automatique, dernière connexion). Une nouvelle tablette est notée dans `plugin-gestion.log`. |
| `device_poll_v2.php` | La tablette récupère la demande de signature en attente, pour un ticket que son compte peut lire. |
| `device_submit_v2.php` / `device_refuse_v2.php` | La tablette renvoie la signature, ou le refus du client. Le ticket de la demande doit être lisible par le compte. |
| `device_direct_sign.php` | Signature lancée depuis la tablette elle-même, pour un ticket lisible ou un bon accessible. Aucun écran ne la relit. |
| `device_send_invoice.php` | Document scanné à la tablette, transmis par mail aux destinataires *Envoi facture par mail* (rien n'est stocké dans GLPI). |

Tous les `device_*.php` demandent **Documents à signer → Signer** au compte de la tablette (depuis la 1.8.9). Pour
recevoir, signer ou refuser une demande, et pour signer en direct un ticket, il lui faut aussi **Voir tous les
tickets** sur les entités de ses clients.

Ces adresses sont déclarées à GLPI comme accessibles sans session de navigateur : chacune vérifie elle-même le jeton.

**Appels depuis un navigateur (CORS)** : tous ces points d'entrée autorisent l'origine donnée par la variable
d'environnement `GLPI_API_CORS_ORIGIN` du serveur, et toute origine (`*`) sans elle. Ils n'acceptent jamais les
cookies du navigateur : l'application s'authentifie par son jeton. Avant la 1.8.9, les `device_*.php` acceptaient
toute origine, même avec la variable définie.

## Préparer un bon (`bl_prepare.php`)

Le parcours de la tablette : rechercher (`?q=BL…`), préparer le bon choisi (POST JSON `save`, `filename`,
`folder` tels que la recherche les renvoie, et `ticket_id` facultatif), puis signer avec `bl_sign.php` et l'`id`
reçu. `?bl=BL…` prépare un bon de Sage par son numéro (c'est aussi ce qu'appelle `combined_sign.php`).

| Mode | Droit demandé (depuis la 1.8.9) |
|---|---|
| Tous | Un droit sur les bons : *Gestion* (Lecture, Créer ou Mettre à jour) ou *Documents à signer* (Lecture ou Signer). |
| Recherche (`q`) | *Gestion* : Lecture, Créer ou Mettre à jour (comme la recherche des PDF de la liste). |
| Enregistrer un bon (sélection, ou `bl` encore inconnu de GLPI) | *Gestion* : Créer ou Mettre à jour. |
| Bon déjà enregistré (sélection ou `bl`) | Lire son ticket, ou avoir accès à son entité. |

Ce qui est enregistré :

- avec `ticket_id` : le ticket doit être modifiable par le compte, et le bon prend l'entité du ticket ; sans ticket,
  le bon va dans l'**entité active** du compte (jamais d'office à la racine) ;
- bon *Local* : seulement un PDF du dossier des bons, `_plugins/gestion/Documents`, nom de fichier seul ; bon *Sage* :
  un numéro de bon seulement (lettres, chiffres, `_`, `-`), et le document doit être lisible dans Sage ;
- le bon n'est **jamais enregistré signé** : un champ `signed` envoyé est ignoré. La signature passe par `bl_sign.php`.

Ce qui est refusé (réponse JSON `{"ok": false, "error": …, "message": …}`, rien n'est enregistré, une ligne dans
`plugin-gestion.log`) :

| Code | Réponse | Raison |
|---|---|---|
| 403 | `missing_gestion_right` | Le droit Gestion du tableau ci-dessus manque. |
| 403 | `ticket_access_denied` | Ticket donné (`ticket_id`) introuvable, ou non modifiable par le compte. |
| 403 | `bl_access_denied` | Le bon existe déjà, pour un ticket ou une entité que le compte ne voit pas. Ni son id ni son lien d'aperçu ne sont renvoyés. |
| 422 | `invalid_local_path` | Bon *Local* hors du dossier des bons : `..`, chemin absolu, sous-dossier, dossier des bons signés, fichier absent ou qui n'est pas un PDF. |
| 422 | `invalid_sage_number` | Bon *Sage* dont le numéro contient autre chose que des lettres, des chiffres, `_` ou `-`. |
| 422 | `sage_document_unreadable` | Bon *Sage* absent de Sage, Sage injoignable ou PDF illisible. |
| 404 | `bl_not_found` | `?bl=` : numéro absent de Sage. |

## Avec le plugin Contrôle départ

Si Contrôle départ est actif et qu'un PC du bon n'est pas validé (niveau 4), `bl_sign.php` et `combined_sign.php` répondent :

```json
{"ok": false, "error": "controle_depart", "message": "5CG0000EX1 : en attente d'un responsable."}
```

avec le statut **403**. Rien n'est signé, ni le bon ni le rapport. L'application montre `message` à la personne, garde la saisie,
et peut renvoyer la même demande après la validation.

| Point d'entrée | Ce qui change |
|---|---|
| `bl_sign.php`, `combined_sign.php` | 403 `controle_depart`. Avec `sign_replayed` à vrai (signature déjà recueillie sans réseau), la signature est **toujours acceptée** : le départ est noté « non contrôlé » et les responsables sont prévenus. À n'envoyer que dans ce cas. |
| `combined_sign.php` | Un seul contrôle pour le bon et le rapport, avant de signer le bon. La liste `materiels` est aussi relue avant : 422 `invalid_materiels`, rien n'est signé. |
| `device_poll_v2.php` | Une demande dont le PC n'est plus validé n'est pas donnée à la tablette. Elle reste en attente. |
| `device_submit_v2.php` | Une signature déjà faite est toujours gardée. |
| `device_direct_sign.php` | Aucun contrôle : cette signature n'est relue par aucun écran et **ne signe aucun bon**. |
| `bl_transport_dispatch.php` | **Jamais refusé.** Le départ est toujours noté, avec une alerte si le PC n'était pas validé. |

## Tablettes : signature déportée (`device_*.php`)

Le parcours : dans la fenêtre de signature (bon Gestion ou rapport RP), le technicien choisit une tablette et clique
sur **Demander la signature** (`ajax/create_remote_signature.php`), puis la fenêtre attend la réponse
(`ajax/request_poll.php`). La tablette interroge `device_poll_v2.php`, reçoit la demande, puis renvoie la signature
(`device_submit_v2.php`) ou le refus du client (`device_refuse_v2.php`). Tout ce parcours dépend du module **Bons de
livraison** et du réglage *Activer la signature déportée* (réponses plus bas), pas du module **Signature à distance**
(la signature par mail) : avant la 1.8.9, les pages du poste étaient refusées quand ce module était coupé.

| Qui | Ce qu'il faut (depuis la 1.8.9) |
|---|---|
| Le technicien, au poste | Être dans **Utilisateurs GLPI autorisés à déclencher** (*Configuration › Gestion*, carte *Signature déportée*) et pouvoir lire le ticket. La fenêtre ne relit que les demandes créées depuis sa propre session. |
| Le compte de la tablette | **Documents à signer → Signer** pour tous les `device_*.php`, et **Voir tous les tickets** (onglet *Assistance* du profil, ligne *Tickets*) pour recevoir, signer et refuser les demandes ; le tout sur les entités de ses clients. *Signer* seul ne suffit pas : la tablette s'enregistre, mais ne reçoit rien. |
| `device_poll_v2.php` | Seule une demande dont le compte peut lire le ticket est transmise. Les autres restent en attente, et chacune est notée une fois dans `plugin-gestion.log` (« non transmise à la tablette »). La tablette reçoit `{"pending": false}`, et le poste attend 8 minutes avant d'afficher « Aucune signature reçue ». |
| `device_submit_v2.php`, `device_refuse_v2.php` | Le ticket de la demande doit être lisible par le compte. |
| `device_direct_sign.php` | `type=ticket` : ticket lisible par le compte. `type=bl` : un bon déjà enregistré doit être accessible (ticket lisible, ou entité du bon) ; un bon encore inconnu de GLPI est accepté. |

Ce qui est refusé (réponse JSON `{"ok": false, "error": …, "message": …}`, rien n'est enregistré, une ligne WARN
dans `plugin-gestion.log` avec le numéro de l'utilisateur) :

| Code | Réponse | Raison |
|---|---|---|
| 403 | `missing_sign_right` | Compte de la tablette sans *Documents à signer → Signer* (tous les `device_*.php`). |
| 403 | `ticket_access_denied` | Ticket que le compte ne peut pas lire : `device_submit_v2.php`, `device_refuse_v2.php`, `device_direct_sign.php`, et au poste. Pour la tablette, il manque le plus souvent *Voir tous les tickets*, ou l'entité du client. |
| 403 | `bl_access_denied` | `device_direct_sign.php`, `type=bl` : bon d'un ticket ou d'une entité que le compte ne voit pas. |
| 403 | `remote_not_authorized` | Au poste : utilisateur hors de *Utilisateurs GLPI autorisés à déclencher*. |
| 400 | `invalid_serial` | Numéro de série (`X-Device-Serial`) de plus de 190 caractères, mal encodé ou avec un caractère de contrôle. |
| 400 | `invalid_reference` | `device_direct_sign.php` : référence de ticket qui n'est pas un nombre, ou référence de bon trop longue ou avec un caractère de contrôle. |

Les autres réponses : `device_unknown` et `device_banned` (403), `request_not_found` (403 : demande inconnue, par
exemple effacée au bout d'un jour, ou d'une autre tablette), `already_done` (409 : demande déjà signée ou refusée),
`module_disabled` (403 : module *Bons de livraison* coupé, pour tous les `device_*.php` et, depuis la 1.8.9, pour les
deux pages du poste), `remote_signature_disabled` (503 : signature déportée coupée, au poste, sur `device_poll_v2.php`
et, depuis la 1.8.9, sur `device_submit_v2.php`, `device_refuse_v2.php` et `device_direct_sign.php` ; rien n'est
enregistré, la demande reste en attente ; `device_checkin.php` et `device_send_invoice.php` ne sont pas coupés),
`method_not_allowed` (405 : une autre méthode que POST, ou que GET ou HEAD pour `device_poll_v2.php`, et rien n'est
enregistré ; le préflight `OPTIONS` répond 204 ; avant la 1.8.9, `device_direct_sign.php` traitait toute méthode
comme un POST). Un champ envoyé en tableau compte comme vide. Le nom de la tablette (`device_checkin.php`) est ramené
à 255 caractères. Le nom du signataire (`device_submit_v2.php`, `device_direct_sign.php`) est ramené à 191
caractères, et une adresse mail de plus de 191 caractères est ignorée (avant : erreur 500, la demande restait en
attente).

**Au poste**, chaque refus des deux pages (`create_remote_signature.php`, `request_poll.php`) porte une phrase en
français, dans le champ `message`, ou dans `error` quand il est déjà rédigé (« ID ticket manquant », « Appareil
inconnu »…). La carte l'affiche telle quelle sous **Demander la signature**, par exemple « La signature déportée est
désactivée dans la configuration du plugin Gestion (carte Signature déportée). ». Avant la 1.8.9, elle affichait la
réponse brute du serveur (« HTTP 503: {"ok":false,…} »). Les codes `error` et les statuts HTTP ne changent pas. La
réponse complète reste dans la console du navigateur (F12).

Chaque **nouvelle tablette** enregistrée par `device_checkin.php`, et chaque changement de nom, est noté dans
`plugin-gestion.log` (numéro, nom, compte, adresse IP). Une tablette inconnue se **bannit** dans la carte *Signature
déportée* : *Supprimer* ne suffit pas, elle se réenregistre à sa connexion suivante.

## Les liens d'aperçu

Les liens d'aperçu des bons (`view_pdf.php`, donnés par `bl_prepare.php` et `ticket_bls.php`) portent un jeton
temporaire. Il est signé avec un secret tiré de la clé de GLPI (`glpicrypt.key`), ou avec la constante ou la
variable d'environnement `GLPI_PDF_PREVIEW_SECRET` si elle est définie. Sans clé GLPI lisible, tous les aperçus par
lien sont refusés. Si la clé change, les liens du jour ne marchent plus : relancer la préparation en donne de
nouveaux. Les liens envoyés avant la 1.8.9 sont refusés pour la même raison.
