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
   carte dans la fenêtre de signature.

Une tablette perdue ou volée se **bannit** (elle ne reçoit plus rien) ; **Débannir** la rétablit, **Supprimer**
l'efface de la liste. La tablette s'authentifie auprès de GLPI par son numéro de série et un jeton d'API (voir
[API et applications](api.md)).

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
  s'ouvre toute seule.
- **Signature BL cliquable depuis le planning GLPI** : les numéros de bon écrits dans les événements du planning
  deviennent des liens qui ouvrent la fenêtre de signature.

## Boutons flottants

Sans le plugin RP, Gestion affiche ses boutons ronds (accueil : scanner ou rechercher un bon ; ticket : signer). Ils
dépendent du droit **Boutons flottants** du profil et de la préférence de chaque utilisateur (**Mes préférences →
Boutons flottants** : jamais, sur téléphone seulement, partout). Avec RP, ce sont les boutons de RP qui s'affichent.
