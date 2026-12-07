---
title: Droits par profil
parent: Guide administrateur
nav_order: 2
---

# Droits par profil

**Où :** Administration → Profils → *le profil* → onglet **GESTION**.

![La grille des droits Gestion d'un profil](../images/admin_droits.png)

## Ce que donne chaque droit

| Ligne de la grille | Case | Ce qu'elle ouvre |
|---|---|---|
| **Ajout de documents à signer** | Lecture | La section *Gestion des documents liés non signé(s)* du ticket et sa fenêtre **Lier des documents** (liste des bons du ticket). |
| | Mettre à jour / ajouter / supprimer | Son bouton **Lier des documents** (il faut aussi pouvoir modifier le ticket ; un bon déjà connu ne se rattache que s'il est accessible : son ticket lisible ou son entité). |
| **Documents à signer** | Lecture | L'onglet **Signatures (BL)** des tickets et le bandeau *Étape suivante* ; l'aperçu du PDF d'un bon qu'il voit (ticket lisible, ou entité du bon) ; l'association automatique des BL. |
| | Signer | Le bouton de validation de la fenêtre de signature. Pour le compte d'une application : la signature par l'API et le départ par transporteur ; pour le compte d'une tablette de signature déportée, tous ses appels (`device_*`), avec en plus le droit de GLPI *Voir tous les tickets* pour recevoir les demandes (voir plus bas). Dans la liste des bons, l'action de masse **Modifier** sur *Signé*, *Date de signature* ou *Users* (le technicien de la signature), et la signature d'un bon par l'API de GLPI (sans ce droit, ces champs sont ignorés, avec un message). Le PDF et le document d'un bon ne se modifient jamais ainsi, même avec ce droit. |
| | Purger | L'action **Supprimer définitivement** dans l'onglet du ticket. |
| **Tous les Documents** | Lecture | Sans effet aujourd'hui (droit historique, vérifié nulle part). |
| **Gestion** | Lecture | Le menu **Gestion → Bons de livraison** : l'accueil et sa carte **Bons de livraison**, la liste ; l'aperçu du PDF d'un bon qu'il voit (ticket lisible, ou entité du bon) et la recherche des PDF ; l'association automatique des BL. |
| | Mettre à jour | Modifier la fiche d'un bon (client, ticket : un ticket qu'il peut modifier, une de ses entités) ; ajouter, associer ou dissocier ses **documents liés**. Pour les voir, *Lecture* ici et le droit **Documents** de GLPI en lecture. |
| | Créer | Les boutons **Ajouter** et **Signature BL** (en haut des pages et sur la carte de l'accueil). Enregistrer un bon depuis **Ajouter**, **Signature BL**, **Signer le BL** du bouton Scanner / Rechercher ou le lien BL du planning demande *Créer* ou *Mettre à jour*, et un ticket qu'il peut modifier ou, sans ticket, une de ses entités (son entité active pour **Signature BL**, le scanner et le planning). Un bon ajouté ainsi est en pratique enregistré non signé : depuis la 1.8.9, la liste ne propose plus de PDF déjà signé. La signature passe par la fenêtre de signature (*Documents à signer → Signer*). |
| | Purger | Supprimer un bon depuis la liste. |
| **Signature à distance** | Lecture | La liste **Demandes envoyées**, sa carte sur l'accueil et la vignette *Signatures à distance en attente*. |
| | Créer | Dans la fenêtre des bons du ticket, **Faire signer à distance** (envoyer) ; **Relancer** et **Annuler la demande** dans le bloc en attente du ticket ; l'action de masse **Faire signer à distance** de la liste des bons. Donnée d'office, à sa création, aux profils qui ont déjà *Documents à signer → Signer* (avec Lecture et Mettre à jour). |
| | Mettre à jour | Les actions de masse **Relancer** et **Annuler la demande** de la liste des demandes (avec Lecture). |
| | Purger | **Supprimer définitivement** dans la liste des demandes (avec Lecture) : une demande close part telle quelle, une demande en attente est d'abord annulée (le lien du client ne fonctionne plus), une demande signée est gardée avec la preuve du document. Donnée d'office aux profils qui ont déjà une case *Purger* sur les bons. |
| **Boutons flottants** | Bouton d'accueil | Le bouton rond de l'accueil (scanner, rechercher). Sans le plugin RP seulement. |
| | Bouton sur les tickets | Le bouton rond des tickets. Sans le plugin RP seulement. |

*Lecture* seule ouvre la liste des demandes : un technicien qui n'a que *Créer* envoie, relance et annule depuis son
ticket, sans voir les demandes des autres — comme il signe des bons sans la liste **Tous les BL**. À la mise à jour
vers la 1.8.7, *Mettre à jour* est donné aux profils qui avaient *Lecture* et *Créer*.

L'aperçu d'un bon de Sage pas encore enregistré dans GLPI demande en plus *Gestion → Créer* ou *Mettre à jour*,
ou *Ajout de documents à signer → Mettre à jour*.

Ce que chaque ligne ouvre sur l'accueil du plugin : [Accueil et modules](modules.md).

## Accès à un bon

Le droit ne suffit pas : pour ouvrir la fenêtre de signature d'un bon, le signer ou en demander la signature à
distance, il faut aussi **pouvoir lire son ticket**, ou, à défaut, avoir accès à l'**entité du bon**. Un bon sans
ticket rangé à l'entité racine ne s'ouvre donc qu'avec un accès à la racine. C'est vrai aussi pour le
compte d'une application (voir [API et applications](api.md)).

**Signature déportée** (tablette) : le bouton *Demander la signature* ne sert qu'aux utilisateurs choisis dans la
configuration (voir [Tablettes, comptoir, tâches](options.md)), pour un ticket qu'ils peuvent lire ; chacun ne relit
que ses propres demandes. La tablette ne reçoit et ne signe que les demandes des tickets que son compte peut lire :
son profil doit avoir, en plus de *Documents à signer → Signer*, le droit de GLPI **Voir tous les tickets** (onglet
*Assistance*, ligne *Tickets*), sur les entités des clients. Sans lui, la tablette ne reçoit aucune demande, même
avec l'entité du client.

L'**association automatique des BL** ne part que d'un utilisateur en interface standard qui a *Gestion → Lecture*
ou *Documents à signer → Lecture* : quand il crée le ticket, ou quand il l'ouvre. Un ticket créé par un client
(interface simplifiée), par mail ou par une tâche automatique est associé à sa première ouverture par un technicien.
Un bon déjà enregistré n'est rattaché, ou proposé à la reprise depuis un autre ticket, que s'il est visible du
technicien (son ticket lisible, ou son entité) : citer le numéro du bon d'un autre client ne le fait pas venir.

## Module coupé : lignes grisées

Quand un module est coupé dans les réglages (**Activation des modules**), ses lignes passent sous la grille, dans un
bloc grisé **Modules coupés** : toutes les lignes des bons pour **Bons de livraison**, **Signature à distance** pour
la signature à distance. Les droits y restent tels quels, mais ne se modifient pas tant que le module est coupé ;
l'enregistrement du profil ne les touche pas. Rallumé, le module retrouve les droits d'avant.

![Les lignes d'un module coupé, grisées sous la grille](../images/admin_droits_coupe.png)

Trois réglages de la configuration filtrent en plus **par utilisateur** : qui peut demander une signature sur
tablette, qui voit le règlement au comptoir, et quels techniciens ont la signature à l'ajout de tâche (voir
[Tablettes, comptoir, tâches](options.md)).

## Droits GLPI à ne pas oublier

- **Tickets** (lecture, modification) : l'onglet Signatures (BL) vit dans le ticket. « Pouvoir lire un ticket »,
  c'est avoir l'entité du ticket et **Voir tous les tickets** (ou *Voir mes tickets* / *Voir tickets assignés* pour
  ses propres tickets). C'est ce droit qui manque le plus souvent au compte d'une tablette ou d'une application.
- **Documents** (lecture) : pour ouvrir les PDF rattachés au ticket.
- L'**entité** : chacun ne voit que les bons des entités de son profil. Le PDF d'un bon (document GLPI) est rangé
  dans l'entité du ticket, ou dans celle du bon s'il n'a pas de ticket, **sans récursivité** : il faut avoir accès à
  cette entité pour le voir. Jusqu'à la 1.8.8, il était le plus souvent à l'entité racine, en récursif ; la mise à jour
  vers la 1.8.9 range les anciens.

## Profils types

| Profil | Droits conseillés |
|---|---|
| **Technicien** | Documents à signer : Lecture, Signer · Ajout de documents : Lecture, Mettre à jour · Boutons flottants : les deux · Signature à distance : Créer |
| **Accueil / comptoir** | Documents à signer : Lecture, Signer · Gestion : Lecture, Créer |
| **Secrétariat / facturation** | Gestion : Lecture · Documents à signer : Lecture · Signature à distance : Lecture, Mettre à jour, Purger |
| **Compte d'une application** (tablette, application du technicien) | Documents à signer : Lecture, Signer · Gestion : Créer, si l'application prépare des bons · Assistance, *Tickets* : **Voir tous les tickets** (tablette de signature déportée, bons d'un ticket), et le droit de modifier les tickets si l'application donne le ticket du bon · le tout avec les entités des clients (voir [API et applications](api.md)) |
| **Administrateur** | Tout |
