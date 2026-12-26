---
title: Guide administrateur
nav_order: 3
has_children: true
permalink: /administrateur/
---

# Guide administrateur

Ce guide s'adresse à la personne qui **installe**, **règle** et **ouvre les droits** de Gestion. Il suppose de
connaître GLPI (profils, entités, notifications, documents).

## Mise en route, dans l'ordre

| Étape | Où | Détail |
|---|---|---|
| 1. Installer et activer le plugin | Configuration → Plugins | [Installation](installation.md) |
| 2. Ouvrir les droits aux profils | Administration → Profils → onglet GESTION | [Droits](droits.md) |
| 3. Vérifier l'accueil et ses modules | Gestion → Bons de livraison | [Accueil et modules](modules.md) |
| 4. Choisir la source des bons (Sage, dossier local) | Configuration → onglet Gestion BL | [Configuration](configuration.md) |
| 5. Régler l'emplacement de la signature sur vos bons | Même page, *Positionnement des éléments* | [Configuration](configuration.md) |
| 6. Régler l'envoi par mail, l'archivage et la signature à distance | Même page, carte *Gestion* | [Configuration](configuration.md) |
| 7. Si besoin : tablettes, comptoir, signature à l'ajout de tâche | Même page | [Tablettes, comptoir, tâches](options.md) |
| 8. Si besoin : applications mobiles | Même page, *API application tierce* | [API et applications](api.md) |

## Avec le plugin Contrôle départ

Facultatif. S'il est actif, un bon ne se signe que si son PC est validé. Rien à régler dans Gestion : les niveaux se choisissent
dans **Configuration → Générale**, onglet **Contrôle départ**. S'il tombe en panne, une signature faite en ligne est refusée avec un message ; le
désactiver débloque tout. Voir [ce qui change pour les utilisateurs](../utilisateur/controle-depart.md).

## Les pages de ce guide

- [Installation et mise à jour](installation.md)
- [Droits par profil](droits.md)
- [Accueil et modules](modules.md)
- [Configuration du plugin](configuration.md)
- [Tablettes, comptoir, tâches et planning](options.md)
- [API et applications](api.md)
- [Dépannage](depannage.md)
