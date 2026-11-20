---
title: Suivre et retrouver les bons
parent: Guide utilisateur
nav_order: 4
---

# Suivre et retrouver les bons

**Où :** Gestion → **Bons de livraison** → **Tous les BL** (module **Bons de livraison** de l'accueil).

![La liste des bons](../images/liste.png)

## Les compteurs

En haut de la liste, quatre chiffres : **tous les bons**, les **bons signés**, les **bons non signés**, et les bons
**non signés depuis plus de 14 jours** (ceux à relancer). Avec *Signature à distance → Lecture*, une cinquième
vignette, **Signatures à distance en attente**, ouvre le suivi des demandes envoyées aux clients (voir
[Faire signer à distance](signature-a-distance.md)).

## La liste

Une ligne par bon : nom du fichier, client, **ticket**, **signé** (coche verte ou croix rouge), **date de
signature**, **signataire** (le nom saisi par le client), technicien, et un bouton **Signer** (bon à signer) ou **Voir**
(bon signé). La colonne **Preuve** donne la référence de la preuve de signature : un clic l'ouvre (voir
[Les preuves de signature](preuves.md)). C'est une liste GLPI classique : **Rechercher** pour filtrer (par exemple les bons non signés d'un
client), tri par colonne, bouton des colonnes en haut à droite, export.

## La fiche d'un bon

Un clic sur le nom ouvre la fiche : nom du document, client, ticket, et l'état (**Signé** ou **Non signé**). Le bouton
au nom du fichier et le lien **Voir le Document** ouvrent le PDF ; **Renvoyer par mail** renvoie un bon signé. À
gauche, l'onglet **Historique** garde la trace des signatures et l'onglet **Preuve** montre la preuve de signature.

![La fiche d'un bon signé](../images/fiche.png)

Depuis la fiche, vous pouvez aussi changer le client ou le ticket du bon, puis **Sauvegarder**.

## Dans le ticket

L'onglet **Signatures (BL)** du ticket montre ses bons : **À faire signer**, ou **Signé** avec le technicien, le signataire et
la date, et le bouton **Voir**.

![Les bons signés d'un ticket](../images/ticket_signes.png)

## Supprimer un bon

Cochez le bon (dans la liste ou dans l'onglet du ticket), puis **Actions → Supprimer définitivement**. La fiche et le
document GLPI sont supprimés, et le fichier aussi pour un bon du dossier local. Un bon venu de **Sage** n'est pas
supprimé dans Sage : seule sa trace dans GLPI disparaît, et un message le rappelle.

Cette action demande le droit **Purger** (ligne *Documents à signer* pour l'onglet du ticket, ligne *Gestion* pour
la liste) et ne s'annule pas.
