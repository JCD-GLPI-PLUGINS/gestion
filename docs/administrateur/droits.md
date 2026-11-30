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
| **Ajout de documents à signer** | Lecture | La section *Gestion des documents liés non signé(s)* du ticket. |
| | Mettre à jour / ajouter / supprimer | Son bouton **Lier des documents**. |
| **Documents à signer** | Lecture | L'onglet **Signatures (BL)** des tickets et le bandeau *Étape suivante*. |
| | Signer | Le bouton de validation de la fenêtre de signature. |
| | Purger | L'action **Supprimer définitivement** dans l'onglet du ticket. |
| **Tous les Documents** | Lecture | Sans effet aujourd'hui (droit historique, vérifié nulle part). |
| **Gestion** | Lecture | Le menu **Gestion → Bons de livraison** : l'accueil et sa carte **Bons de livraison**, la liste. |
| | Mettre à jour | Modifier la fiche d'un bon (client, ticket) ; ajouter, associer ou dissocier ses **documents liés**. Pour les voir, *Lecture* ici et le droit **Documents** de GLPI en lecture. |
| | Créer | Les boutons **Ajouter** et **Signature BL** (en haut des pages et sur la carte de l'accueil). |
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

Ce que chaque ligne ouvre sur l'accueil du plugin : [Accueil et modules](modules.md).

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

- **Tickets** (lecture, modification) : l'onglet Signatures (BL) vit dans le ticket.
- **Documents** (lecture) : pour ouvrir les PDF rattachés au ticket.
- L'**entité** : chacun ne voit que les bons des entités de son profil.

## Profils types

| Profil | Droits conseillés |
|---|---|
| **Technicien** | Documents à signer : Lecture, Signer · Ajout de documents : Lecture, Mettre à jour · Boutons flottants : les deux · Signature à distance : Créer |
| **Accueil / comptoir** | Documents à signer : Lecture, Signer · Gestion : Lecture, Créer |
| **Secrétariat / facturation** | Gestion : Lecture · Documents à signer : Lecture · Signature à distance : Lecture, Mettre à jour, Purger |
| **Administrateur** | Tout |
