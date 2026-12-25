---
title: Guide utilisateur
nav_order: 2
has_children: true
permalink: /utilisateur/
---

# Guide utilisateur

Ce guide explique, pas à pas, comment faire signer un bon de livraison avec GLPI. Chaque page tient en quelques
minutes. Vous n'avez rien à installer ni à régler : c'est le travail de l'administrateur.

## Où se trouve le plugin

Il est à deux endroits :

| Où | À quoi ça sert |
|---|---|
| Dans chaque **ticket**, l'onglet **Signatures (BL)** | Les bons rattachés au ticket, leur état, le bouton **Signer**. C'est là que vous travaillez au quotidien. |
| **Gestion → Bons de livraison** | L'**accueil** du plugin : les compteurs de ce qui attend, puis une carte par module (ci-dessous). |

### L'accueil

![L'accueil : les compteurs, puis une carte par module](../images/accueil_modules.png)

| Module | Ses pages |
|---|---|
| **Bons de livraison** | **Tous les BL** : la liste des bons, avec des compteurs (signés, non signés, en retard) et la preuve de chaque signature ; **Ajouter un BL** ; **Signature BL**. |
| **Signature à distance** | **Demandes envoyées** : le suivi des demandes de signature à distance. |

**+ Ajouter** et **Signature BL** restent aussi en haut de toutes les pages du plugin. Chaque compteur ouvre sa
liste ; en haut de chaque page d'un module, la barre **Accueil** ramène ici. Vous ne voyez que les modules (et les
boutons) que vos droits ouvrent ; l'administrateur peut aussi couper chacun des deux modules.

## Les mots à connaître

- **Bon** ou **BL** : le bon de livraison (ou de commande, BC) à faire signer, un fichier PDF. Il vient de Sage (le
  logiciel de gestion) ou d'un dossier du serveur GLPI.
- **Rattacher** un bon : le lier à un ticket. Un bon n'est rattaché qu'à un seul ticket.
- **Rapport** : le rapport d'intervention du plugin RP. Quand RP est installé, le client peut signer le rapport et les
  bons en une seule fois.

## Ce que vous voyez selon vos droits

Vos droits sont réglés par l'administrateur, dans votre profil GLPI. Si un écran de ce guide n'apparaît pas chez vous,
demandez-le à votre administrateur.

| Vous pouvez… | Il vous faut le droit… |
|---|---|
| Voir l'onglet **Signatures (BL)** d'un ticket et ses bons | Documents à signer → Lecture |
| **Faire signer** un bon | Documents à signer → Signer (avec le rapport d'intervention, le droit de produire ce rapport suffit) |
| Rattacher des bons depuis le ticket (**Lier des documents**) | Ajout de documents à signer → Mettre à jour, et le droit de modifier le ticket |
| Ouvrir **Gestion → Bons de livraison** | Gestion → Lecture (Créer pour **Ajouter**) |
| Faire signer à distance, relancer, annuler (dans le ticket) | Signature à distance → Créer |
| Suivre les demandes de signature à distance (liste) | Signature à distance → Lecture |
| Relancer ou annuler en masse depuis la liste | Signature à distance → Lecture et Mettre à jour |
| Supprimer une demande depuis la liste | Signature à distance → Lecture et Purger |
| Supprimer un bon | Documents à signer, ou Gestion → Purger |

Pour ouvrir un bon ou le signer seul, il faut en plus pouvoir lire son ticket ou, à défaut, avoir accès à son entité.
Pour le signer avec le rapport, ou signer plusieurs bons à la fois, il faut pouvoir lire le ticket. Sinon, la
fenêtre affiche « Accès refusé ». De même, le PDF d'un bon signé ne se voit qu'avec un accès à l'entité de son
ticket.

## Les pages de ce guide

1. [Rattacher un bon à un ticket](rattacher.md)
2. [Faire signer un bon](signer.md) : la page la plus importante
3. [Faire signer sur une tablette](tablette.md)
4. [Faire signer à distance](signature-a-distance.md) : le client signe depuis un lien reçu par e-mail
   Avec le plugin Contrôle départ : [ce qui change](controle-depart.md)
5. [Suivre et retrouver les bons](suivre.md)
6. [Les preuves de signature](preuves.md) : qui a signé, quand, et si le PDF est intact
7. [Sur le terrain](terrain.md) : sans réseau, boutons flottants, planning, signature à l'ajout d'une tâche
8. [Questions fréquentes et petit lexique](questions.md)
