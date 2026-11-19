---
title: Accueil et modules
parent: Guide administrateur
nav_order: 2.5
---

# Accueil et modules

**Où :** **Gestion → Bons de livraison**. Depuis la version 1.9.3 (GLPI 12) et 1.8.6 (GLPI 11), ce menu ouvre un
accueil : les compteurs des bons, puis une carte par module.

![L'accueil : les compteurs, puis une carte par module](../images/accueil_modules.png)

## 1. Ouvrir les droits

**Administration → Profils**, le profil, onglet **GESTION**. Deux lignes ouvrent les modules :

![Les deux lignes qui ouvrent les modules de l'accueil](../images/admin_droits_modules.png)

| Module de l'accueil | Pages et boutons | Il faut |
|---|---|---|
| **Bons de livraison** | **Tous les BL** | *Gestion* → Lecture |
| | **Ajouter un BL** et **Signature BL**, sur la carte et en haut des pages | *Gestion* → Créer |
| **Signature à distance** | **Demandes envoyées** | *Signature à distance* → Suivre les demandes |

L'action de masse **Faire signer à distance** de la liste des bons demande *Signature à distance → Envoyer, relancer,
annuler*. Sans le droit, ni carte ni bouton ; sans aucune de ces lignes, le menu **Gestion → Bons de livraison**
n'apparaît pas. Un changement de droit se voit après un changement de profil ou une reconnexion.

## 2. Régler la signature à distance

**Configuration → Générale**, onglet **Gestion BL**, carte **Gestion** :

- **Signature à distance** : allume ou éteint le module **Signature à distance** et l'action de masse. Réglage commun
  avec le plugin RP.
- **Mail client : domaines à ne pas proposer** : vos propres domaines. L'envoi en masse s'en sert pour trouver
  l'adresse du client : celle d'un demandeur du ticket du bon, hors de ces domaines. Un bon sans ticket ou sans
  adresse est laissé de côté, avec la raison.

Le détail de ces réglages : [Configuration](configuration.md), partie *Signature à distance*.

## 3. Vérifier

Avec un profil concerné, ouvrez **Gestion → Bons de livraison** : l'accueil montre les cartes permises, et **+
Ajouter** et **Signature BL** en haut de la page pour qui a le droit de créer. Mode d'emploi :
[Guide utilisateur](../utilisateur/index.md) et [Faire signer à distance](../utilisateur/signature-a-distance.md).

Avec le plugin **RP**, les rapports ont leur propre accueil (**Gestion → Rapports d'intervention**), réglé dans RP.
