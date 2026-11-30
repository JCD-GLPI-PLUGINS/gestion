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
au nom du fichier et le lien **Voir le Document** ouvrent le PDF ; **Renvoyer par mail** renvoie un bon signé ;
**Document lié**, présent seulement s'il y en a, ouvre le document lié (ou l'onglet, quand il y en a plusieurs). À
gauche, **Documents liés**, l'onglet **Historique** (la trace des signatures) et l'onglet **Preuve** (la preuve de
signature).

![La fiche d'un bon signé](../images/fiche.png)

Depuis la fiche, vous pouvez aussi changer le client ou le ticket du bon, puis **Sauvegarder**.

## Les documents liés

L'onglet **Documents liés** rattache au bon d'autres documents : photo, plan, bon de retour, accord du client…

![L'onglet Documents liés d'un bon](../images/fiche_documents.png)

- **Ajouter un document** : déposez un fichier, puis **Ajouter un nouveau fichier** ;
- **Associer un document existant** : choisissez un document déjà dans GLPI, puis **Associer** ;
- pour dissocier : cochez la ligne, **Actions → Supprimer définitivement la relation**. Le document reste dans GLPI.
- pour plusieurs bons à la fois : cochez-les dans la liste, **Actions → Ajouter un document** ou **Supprimer un document**
  (le lien seulement, le document reste dans GLPI).

Cela marche aussi dans l'autre sens : **Gestion → Documents**, la fiche d'un document, onglet **Éléments rattachés** →
type *Bons de livraison*. Le lien apparaît aussitôt sur la fiche du bon.

![Un document GLPI et le bon auquel il est rattaché](../images/document_rattache.png)

Le PDF du bon lui-même n'est pas un document lié : il a déjà son bouton. Sa fiche dans **Gestion → Documents** dit à
quel bon il appartient :

![La fiche du PDF d'un bon signé](../images/document_signe.png)

Voir les documents liés demande *Gestion → Lecture* et le droit **Documents** de GLPI en lecture ; en ajouter ou en
dissocier, *Gestion → Mettre à jour*. Supprimer un bon ne supprime pas ses documents liés.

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
