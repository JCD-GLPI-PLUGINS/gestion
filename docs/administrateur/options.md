---
title: Tablettes, comptoir, tâches et planning
parent: Guide administrateur
nav_order: 4
---

# Tablettes, comptoir, tâches et planning

Quatre options, chacune dans sa carte de la configuration, désactivées à l'installation.

## Signature déportée (tablettes)

Le client signe sur une tablette posée à l'accueil, l'utilisateur garde son poste (voir le
[guide utilisateur](../utilisateur/tablette.md)).

![La carte Signature déportée](../images/admin_config_deportee.png)

1. Installez l'application de signature sur la tablette et lancez-la : elle **s'enregistre toute seule** et apparaît
   dans **Appareils connectés** (numéro de série, nom, adresse IP, dernière connexion, statut).
2. Activez **Activer la signature déportée**.
3. Choisissez les **utilisateurs GLPI autorisés à déclencher** une demande de signature. Les autres ne voient pas la
   carte dans la fenêtre de signature, et le serveur refuse leurs demandes (depuis la 1.8.9). Il faut aussi pouvoir
   lire le ticket.

La signature déportée dépend du module **Bons de livraison** (carte *Activation des modules*, voir
[Accueil et modules](modules.md)), pas du module **Signature à distance** : couper la signature par mail ne coupe pas
la tablette. Avant la 1.8.9, *Demander la signature* était alors refusé. **Activer la signature déportée** à Non coupe
tout le parcours : la carte disparaît, et la tablette ne reçoit plus de demande ; depuis la 1.8.9, elle ne peut plus
non plus signer, refuser ni signer en direct. Elle s'enregistre toujours, et l'envoi d'un scan par mail continue.

Une tablette perdue ou volée se **bannit** (elle ne reçoit plus rien) ; **Débannir** la rétablit, **Supprimer**
l'efface de la liste, mais elle se réenregistre à sa connexion suivante : pour l'écarter, la bannir. La tablette
s'authentifie auprès de GLPI par son numéro de série et le jeton d'API d'un compte qui a **Documents à signer →
Signer** et le droit de GLPI **Voir tous les tickets** (onglet *Assistance* du profil, ligne *Tickets*), sur les
entités des clients ; elle ne reçoit que les demandes des tickets que ce compte peut lire. Sans *Voir tous les
tickets*, elle ne reçoit rien (voir [API et applications](api.md)).
Chaque nouvelle tablette est notée dans `plugin-gestion.log` : une tablette inconnue dans la liste se bannit.

## Facturation comptoir

![La carte Facturation comptoir](../images/admin_config_comptoir.png)

**Activer la facturation comptoir sur BL**, puis choisissez les **utilisateurs GLPI autorisés** (en général
l'accueil). Ils voient dans la fenêtre de signature la case **Règlement effectué** ; cochée, le bon est marqué *payé au
comptoir* (colonne de la liste) et :

| Réglage | Effet quand le règlement est coché |
|---|---|
| **Mail interne de confirmation de paiement comptoir** | Le PDF signé part aussi à cette adresse (la comptabilité, par exemple). |
| **Titre du règlement comptoir** | Le texte de la mention (*Payée au comptoir* par défaut). |
| **Libellé « Payé comptoir » sur le BL** | Activé : la mention, suivie de la date et de l'heure, est écrite sur le PDF signé. |

Les montants TTC et HT ne sont pas encore lus dans Sage : la fenêtre ne les affiche pas.

## Signature à l'ajout de tâche et planning

![La carte Signature BL à l'ajout de tâche](../images/admin_config_tache.png)

- **Technicien(s) autorisé(s)** et **Déclencheur(s) sur état de tâche** (*Fait* par défaut) : quand l'un de ces
  techniciens enregistre une tâche dans cet état sur un ticket qui a des bons à signer, la fenêtre de signature
  s'ouvre toute seule. Il leur faut aussi pouvoir lire le ticket et, pour valider, le droit *Documents à signer →
  Signer* (voir [Droits](droits.md)).
- **Signature BL cliquable depuis le planning GLPI** : les numéros de bon écrits dans les événements du planning
  deviennent des liens qui ouvrent la fenêtre de signature.

## Boutons flottants

Sans le plugin RP, Gestion affiche ses boutons ronds (accueil : scanner ou rechercher un bon ; ticket : signer). Ils
dépendent du droit **Boutons flottants** du profil et de la préférence de chaque utilisateur (**Mes préférences →
Boutons flottants** : jamais, sur téléphone seulement, partout). Avec RP, ce sont les boutons de RP qui s'affichent.
